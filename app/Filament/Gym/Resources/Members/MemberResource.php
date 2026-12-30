<?php

declare(strict_types=1);

namespace App\Filament\Gym\Resources\Members;

use App\Actions\ChangeMemberRole;
use App\Actions\SuspendMember;
use App\Enums\GymRole;
use App\Enums\PaymentMethod;
use App\Filament\Gym\RegisterMembershipAction;
use App\Filament\RunsBusinessActions;
use App\Models\GymMember;
use App\Support\CurrentGym;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Select;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class MemberResource extends Resource
{
    use RunsBusinessActions;

    protected static ?string $model = GymMember::class;

    protected static bool $isScopedToTenant = false;

    protected static ?string $slug = 'personas';

    protected static ?string $modelLabel = 'persona';

    protected static ?string $pluralModelLabel = 'personas';

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $navigationLabel = 'Personas';

    protected static ?int $navigationSort = 5;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['user', 'memberships' => fn ($query) => $query->whereNull('cancelled_at')]))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('user.name')->label('Persona')->searchable(['name', 'email'])
                    ->description(fn (GymMember $record): string => $record->user->email),
                TextColumn::make('role')->label('Rol')->badge(),
                TextColumn::make('membership')->label('Membresía')
                    ->getStateUsing(fn (GymMember $record): ?string => self::membershipLabel($record))
                    ->placeholder('No necesita'),
                TextColumn::make('suspended_at')->label('Acceso')->badge()
                    ->getStateUsing(fn (GymMember $record): string => $record->isSuspended() ? 'Suspendido' : 'Activo')
                    ->color(fn (string $state): string => $state === 'Activo' ? 'success' : 'danger'),
                TextColumn::make('created_at')->label('Desde')->date('d/m/Y')
                    ->timezone(app(CurrentGym::class)->get()->timezone)
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('role')->label('Rol')->options(GymRole::class),
                TernaryFilter::make('suspended_at')->label('Suspendidos')->nullable(),
            ])
            ->recordActions([
                RegisterMembershipAction::make()
                    ->visible(fn (GymMember $record): bool => $record->role === GymRole::Member && ! $record->isSuspended())
                    ->fillForm(fn (GymMember $record): array => ['user_id' => $record->user_id, 'method' => PaymentMethod::Cash]),
                ActionGroup::make([
                    Action::make('changeRole')
                        ->label('Cambiar rol')
                        ->icon(Heroicon::OutlinedIdentification)
                        ->authorize('changeRole')
                        ->fillForm(fn (GymMember $record): array => ['role' => $record->role->value])
                        ->schema([Select::make('role')->label('Rol')->options(GymRole::class)->required()])
                        ->successNotificationTitle('Rol cambiado')
                        ->action(function (Action $action, GymMember $record, array $data, ChangeMemberRole $changeMemberRole): void {
                            self::attempt(fn () => $changeMemberRole->handle($record, $data['role']));
                            $action->success();
                        }),
                    Action::make('suspend')
                        ->label('Suspender')
                        ->icon(Heroicon::OutlinedNoSymbol)
                        ->color('danger')
                        ->authorize('suspend')
                        ->visible(fn (GymMember $record): bool => ! $record->isSuspended())
                        ->requiresConfirmation()
                        ->modalHeading(fn (GymMember $record): string => "Suspender a {$record->user->name}")
                        ->modalDescription('No podrá entrar a este gimnasio ni reservar. Sus reservas se conservan.')
                        ->successNotificationTitle('Acceso suspendido')
                        ->action(function (Action $action, GymMember $record, SuspendMember $suspendMember): void {
                            self::attempt(fn () => $suspendMember->handle($record));
                            $action->success();
                        }),
                    Action::make('reactivate')
                        ->label('Reactivar')
                        ->icon(Heroicon::OutlinedCheckCircle)
                        ->authorize('suspend')
                        ->visible(fn (GymMember $record): bool => $record->isSuspended())
                        ->successNotificationTitle('Acceso reactivado')
                        ->action(function (Action $action, GymMember $record): void {
                            $record->update(['suspended_at' => null]);
                            $action->success();
                        }),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageMembers::route('/')];
    }

    /** Hasta cuándo tiene pagado, contando renovaciones. */
    private static function membershipLabel(GymMember $member): ?string
    {
        $lastDay = $member->memberships->max('ends_on');

        return match (true) {
            $lastDay === null => $member->role === GymRole::Member ? 'Sin membresía' : null,
            $lastDay < app(CurrentGym::class)->today() => 'Venció el '.RegisterMembershipAction::date($lastDay),
            default => 'Hasta el '.RegisterMembershipAction::date($lastDay),
        };
    }
}
