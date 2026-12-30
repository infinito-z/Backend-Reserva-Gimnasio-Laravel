<?php

declare(strict_types=1);

namespace App\Filament\Gym\Resources\Memberships;

use App\Actions\CancelMembership;
use App\Actions\FreezeMembership;
use App\Actions\ResumeMembership;
use App\Enums\MembershipStatus;
use App\Enums\PaymentMethod;
use App\Filament\Gym\RegisterMembershipAction;
use App\Filament\RunsBusinessActions;
use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Support\CurrentGym;
use App\Support\Money;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Membresías con su pago. */
class MembershipResource extends Resource
{
    use RunsBusinessActions;

    protected static ?string $model = Membership::class;

    protected static bool $isScopedToTenant = false;

    protected static ?string $slug = 'membresias';

    protected static ?string $modelLabel = 'membresía';

    protected static ?string $pluralModelLabel = 'membresías';

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $navigationLabel = 'Membresías';

    protected static ?int $navigationSort = 4;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    /** @return Builder<Membership> */
    public static function getEloquentQuery(): Builder
    {
        return Membership::with(['user', 'plan', 'freezes', 'payment.recordedBy']);
    }

    public static function table(Table $table): Table
    {
        $gym = app(CurrentGym::class);
        $timezone = $gym->get()->timezone;
        $today = $gym->today();
        $inAWeek = CarbonImmutable::parse($today)->addWeek()->toDateString();

        return $table
            ->defaultSort('ends_on')
            ->columns([
                TextColumn::make('user.name')->label('Persona')->searchable(['name', 'email'])
                    ->description(fn (Membership $record): string => $record->plan->name)
                    ->tooltip(fn (Membership $record): string => $record->user->email),
                TextColumn::make('starts_on')->label('Inicio')->date('d/m/Y')->sortable(),
                TextColumn::make('ends_on')->label('Vence')->date('d/m/Y')->sortable(),
                TextColumn::make('status')->label('Estado')->badge()
                    ->getStateUsing(fn (Membership $record): MembershipStatus => $record->status($today))
                    ->description(function (Membership $record) use ($today): ?string {
                        $freeze = $record->cancelled_at === null ? $record->pendingFreeze($today) : null;

                        return $freeze === null ? null : 'Congelada '.CarbonImmutable::parse($freeze->starts_on)->format('d/m').' al '.CarbonImmutable::parse($freeze->ends_on)->format('d/m');
                    }),
                TextColumn::make('payment.amount_cents')->label('Pago')
                    ->formatStateUsing(fn (int $state): string => Money::format($state))
                    ->description(fn (Membership $record): string => trim($record->payment?->method->getLabel().' '.$record->payment?->operation_number)),
                TextColumn::make('payment.created_at')->label('Registrado')->dateTime('d/m/Y H:i')->timezone($timezone)
                    ->description(fn (Membership $record): string => $record->payment->recordedBy->name ?? 'Sistema')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Filter::make('current')->label('Sin vencidas ni anuladas')->default()
                    ->query(fn (Builder $query) => $query->whereNull('cancelled_at')->where('ends_on', '>=', $today)),
                Filter::make('expiring')->label('Vencen en 7 días')
                    ->query(fn (Builder $query) => $query->whereNull('cancelled_at')->whereBetween('ends_on', [$today, $inAWeek])),
                SelectFilter::make('membership_plan_id')->label('Plan')
                    ->options(fn (): array => MembershipPlan::orderBy('name')->pluck('name', 'id')->all()),
                SelectFilter::make('method')->label('Medio de pago')->options(PaymentMethod::class)
                    ->query(fn (Builder $query, array $data) => $query->when(
                        $data['value'] ?? null,
                        fn (Builder $query, string $method) => $query->whereRelation('payment', 'method', $method),
                    )),
            ])
            ->recordActions([
                RegisterMembershipAction::make('renew')
                    ->label('Renovar')
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->visible(fn (Membership $record): bool => $record->cancelled_at === null)
                    ->fillForm(fn (Membership $record): array => [
                        'user_id' => $record->user_id,
                        'membership_plan_id' => $record->plan->is_active ? $record->membership_plan_id : null,
                        'method' => PaymentMethod::Cash,
                    ]),
                ActionGroup::make([
                    Action::make('freeze')
                        ->label('Congelar')
                        ->icon(Heroicon::OutlinedPause)
                        ->authorize('freeze')
                        ->visible(fn (Membership $record): bool => $record->status($today) === MembershipStatus::Active && $record->pendingFreeze($today) === null)
                        ->modalDescription('Los días congelados se suman al vencimiento. Sus clases y reservas de esos días se cancelan.')
                        ->modalSubmitActionLabel('Congelar')
                        ->fillForm(['starts_on' => $today])
                        ->schema([
                            DatePicker::make('starts_on')->label('Primer día')->required(),
                            DatePicker::make('ends_on')->label('Último día')->required()->afterOrEqual('starts_on'),
                        ])
                        ->successNotificationTitle('Membresía congelada')
                        ->action(function (Action $action, Membership $record, array $data, FreezeMembership $freezeMembership): void {
                            self::attempt(fn () => $freezeMembership->handle(
                                $record,
                                CarbonImmutable::parse($data['starts_on'])->toDateString(),
                                CarbonImmutable::parse($data['ends_on'])->toDateString(),
                            ));
                            $action->success();
                        }),
                    Action::make('resume')
                        ->label('Reanudar')
                        ->icon(Heroicon::OutlinedPlay)
                        ->authorize('freeze')
                        ->visible(fn (Membership $record): bool => $record->cancelled_at === null && $record->pendingFreeze($today) !== null)
                        ->requiresConfirmation()
                        ->modalHeading('Quitar el congelamiento')
                        ->modalDescription('Vuelve a correr desde hoy. Los días sin usar se restan del vencimiento.')
                        ->successNotificationTitle('Membresía reanudada')
                        ->action(function (Action $action, Membership $record, ResumeMembership $resumeMembership): void {
                            self::attempt(fn () => $resumeMembership->handle($record));
                            $action->success();
                        }),
                    Action::make('cancel')
                        ->label('Anular')
                        ->icon(Heroicon::OutlinedXCircle)
                        ->color('danger')
                        ->authorize('cancel')
                        ->visible(fn (Membership $record): bool => $record->cancelled_at === null)
                        ->requiresConfirmation()
                        ->modalHeading('Anular membresía y pago')
                        ->modalDescription('Para corregir un registro equivocado. Sus clases y reservas futuras sin otra membresía se cancelan. No se puede deshacer.')
                        ->modalSubmitActionLabel('Sí, anular')
                        ->modalCancelActionLabel('Volver')
                        ->successNotificationTitle('Membresía anulada')
                        ->action(function (Action $action, Membership $record, CancelMembership $cancelMembership): void {
                            self::attempt(fn () => $cancelMembership->handle($record));
                            $action->success();
                        }),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageMemberships::route('/')];
    }
}
