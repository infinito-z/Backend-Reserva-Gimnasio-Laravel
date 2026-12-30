<?php

declare(strict_types=1);

namespace App\Filament\Gym\Resources\Spaces;

use App\Actions\DeactivateSpace;
use App\Actions\UpdateSpace;
use App\Enums\SpaceType;
use App\Filament\RunsBusinessActions;
use App\Models\Space;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class SpaceResource extends Resource
{
    use RunsBusinessActions;

    protected static ?string $model = Space::class;

    protected static bool $isScopedToTenant = false;

    protected static ?string $slug = 'espacios';

    protected static ?string $modelLabel = 'espacio';

    protected static ?string $pluralModelLabel = 'espacios';

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $navigationLabel = 'Espacios';

    protected static ?int $navigationSort = 7;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->label('Nombre')->required()->maxLength(100)->columnSpanFull(),
            Select::make('type')->label('Tipo')->options(SpaceType::class)->required(),
            TextInput::make('capacity')->label('Capacidad')->integer()->minValue(1)->maxValue(100)->required(),
            Textarea::make('description')->label('Descripción')->maxLength(500)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label('Nombre')->searchable()->sortable(),
                TextColumn::make('type')->label('Tipo'),
                TextColumn::make('capacity')->label('Capacidad')->sortable(),
                IconColumn::make('is_active')->label('Activo')->boolean(),
            ])
            ->filters([TernaryFilter::make('is_active')->label('Activos')->default(true)])
            ->recordActions([
                EditAction::make()->using(fn (Space $record, array $data, UpdateSpace $updateSpace): Space => self::attempt(
                    fn (): Space => $updateSpace->handle($record, ...self::attributes($data)),
                )),
                Action::make('deactivate')
                    ->label('Desactivar')
                    ->icon(Heroicon::OutlinedNoSymbol)
                    ->color('danger')
                    ->authorize('delete')
                    ->visible(fn (Space $record): bool => $record->is_active)
                    ->requiresConfirmation()
                    ->modalHeading(fn (Space $record): string => "Desactivar {$record->name}")
                    ->modalDescription(function (Space $record): string {
                        $upcoming = $record->bookings()->occupying(now(), now()->addYears(10))->count();

                        return "No admitirá reservas nuevas. Reservas próximas que se conservan: {$upcoming}.";
                    })
                    ->successNotificationTitle('Espacio desactivado')
                    ->action(function (Action $action, Space $record, DeactivateSpace $deactivateSpace): void {
                        self::attempt(fn () => $deactivateSpace->handle($record));
                        $action->success();
                    }),
                Action::make('reactivate')
                    ->label('Reactivar')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->authorize('update')
                    ->visible(fn (Space $record): bool => ! $record->is_active)
                    ->successNotificationTitle('Espacio reactivado')
                    ->action(function (Action $action, Space $record): void {
                        $record->reactivate();
                        $action->success();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageSpaces::route('/')];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{name: string, description: string, capacity: int, type: SpaceType}
     */
    public static function attributes(array $data): array
    {
        return [
            'name' => trim($data['name']),
            'description' => $data['description'] ?? '',
            'capacity' => (int) $data['capacity'],
            'type' => $data['type'],
        ];
    }
}
