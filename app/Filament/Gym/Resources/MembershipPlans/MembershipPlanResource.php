<?php

declare(strict_types=1);

namespace App\Filament\Gym\Resources\MembershipPlans;

use App\Actions\SaveMembershipPlan;
use App\Enums\DurationUnit;
use App\Filament\RunsBusinessActions;
use App\Models\MembershipPlan;
use App\Support\Money;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class MembershipPlanResource extends Resource
{
    use RunsBusinessActions;

    protected static ?string $model = MembershipPlan::class;

    protected static bool $isScopedToTenant = false;

    protected static ?string $slug = 'planes';

    protected static ?string $modelLabel = 'plan';

    protected static ?string $pluralModelLabel = 'planes';

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $navigationLabel = 'Planes';

    protected static ?int $navigationSort = 8;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->label('Nombre')->required()->maxLength(100),
            TextInput::make('price')
                ->label('Precio')
                ->prefix('S/')
                ->required()
                ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_scalar($value) || preg_match(Money::PATTERN, trim((string) $value)) !== 1 || Money::parse((string) $value) === 0) {
                        $fail('Escribe un precio mayor a cero, por ejemplo 120 o 99.90');
                    }
                }),
            TextInput::make('duration_count')->label('Duración')->integer()->minValue(1)->maxValue(365)->default(1)->required(),
            Select::make('duration_unit')->label('Unidad')->options(DurationUnit::class)->default(DurationUnit::Month)->required()->selectablePlaceholder(false),
            TextInput::make('weekly_limit')->label('Límite por semana')->integer()->minValue(1)->maxValue(100)
                ->placeholder('Sin límite')
                ->helperText('Suma clases y espacios, de lunes a domingo.')
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('price_cents')
            ->columns([
                TextColumn::make('name')->label('Nombre')->searchable()->sortable(),
                TextColumn::make('price_cents')->label('Precio')->formatStateUsing(fn (int $state): string => Money::format($state))->sortable(),
                TextColumn::make('duration_count')->label('Duración')->formatStateUsing(fn (MembershipPlan $record): string => $record->durationLabel()),
                TextColumn::make('weekly_limit')->label('Por semana')->placeholder('Sin límite'),
                IconColumn::make('is_active')->label('Activo')->boolean(),
            ])
            ->filters([TernaryFilter::make('is_active')->label('Activos')->default(true)])
            ->recordActions([
                EditAction::make()
                    ->modalDescription('Los cambios valen para los pagos que registres después.')
                    ->mutateRecordDataUsing(fn (array $data): array => [...$data, 'price' => Money::toInput($data['price_cents'])])
                    ->using(fn (MembershipPlan $record, array $data, SaveMembershipPlan $savePlan): MembershipPlan => self::attempt(
                        fn (): MembershipPlan => $savePlan->handle($record, ...self::attributes($data)),
                    )),
                Action::make('deactivate')
                    ->label('Desactivar')
                    ->icon(Heroicon::OutlinedNoSymbol)
                    ->color('danger')
                    ->authorize('update')
                    ->visible(fn (MembershipPlan $record): bool => $record->is_active)
                    ->requiresConfirmation()
                    ->modalHeading(fn (MembershipPlan $record): string => "Desactivar {$record->name}")
                    ->modalDescription('No se podrá vender. Las membresías ya pagadas siguen igual.')
                    ->successNotificationTitle('Plan desactivado')
                    ->action(function (Action $action, MembershipPlan $record): void {
                        $record->update(['is_active' => false]);
                        $action->success();
                    }),
                Action::make('reactivate')
                    ->label('Reactivar')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->authorize('update')
                    ->visible(fn (MembershipPlan $record): bool => ! $record->is_active)
                    ->successNotificationTitle('Plan reactivado')
                    ->action(function (Action $action, MembershipPlan $record): void {
                        $record->update(['is_active' => true]);
                        $action->success();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageMembershipPlans::route('/')];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{name: string, priceCents: int, durationCount: int, durationUnit: DurationUnit, weeklyLimit: int|null}
     */
    public static function attributes(array $data): array
    {
        return [
            'name' => trim($data['name']),
            'priceCents' => Money::parse((string) $data['price']),
            'durationCount' => (int) $data['duration_count'],
            'durationUnit' => $data['duration_unit'],
            'weeklyLimit' => filled($data['weekly_limit'] ?? null) ? (int) $data['weekly_limit'] : null,
        ];
    }
}
