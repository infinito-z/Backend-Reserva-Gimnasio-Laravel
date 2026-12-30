<?php

declare(strict_types=1);

namespace App\Filament\Gym\Resources\ClassTypes;

use App\Actions\DeactivateClassType;
use App\Actions\SaveClassType;
use App\Enums\Difficulty;
use App\Filament\RunsBusinessActions;
use App\Models\ClassType;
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

class ClassTypeResource extends Resource
{
    use RunsBusinessActions;

    protected static ?string $model = ClassType::class;

    protected static bool $isScopedToTenant = false;

    protected static ?string $slug = 'tipos-de-clase';

    protected static ?string $modelLabel = 'tipo de clase';

    protected static ?string $pluralModelLabel = 'tipos de clase';

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $navigationLabel = 'Tipos de clase';

    protected static ?int $navigationSort = 7;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('name')->label('Nombre')->required()->maxLength(100)->columnSpanFull(),
            TextInput::make('duration_minutes')->label('Duración en minutos')->integer()->minValue(15)->maxValue(480)->default(60)->required()
                ->helperText(fn (string $operation): ?string => $operation === 'edit' ? 'Vale para los horarios que crees después.' : null),
            Select::make('difficulty')->label('Dificultad')->options(Difficulty::class)->required(),
            Textarea::make('description')->label('Descripción')->maxLength(500)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label('Nombre')->searchable()->sortable()->description(fn (ClassType $record): string => $record->description)->wrap(),
                TextColumn::make('duration_minutes')->label('Duración')->suffix(' min')->sortable(),
                TextColumn::make('difficulty')->label('Dificultad'),
                IconColumn::make('is_active')->label('Activo')->boolean(),
            ])
            ->filters([TernaryFilter::make('is_active')->label('Activos')->default(true)])
            ->recordActions([
                EditAction::make()->using(fn (ClassType $record, array $data, SaveClassType $saveClassType): ClassType => self::attempt(
                    fn (): ClassType => $saveClassType->handle($record, ...self::attributes($data)),
                )),
                Action::make('deactivate')
                    ->label('Desactivar')
                    ->icon(Heroicon::OutlinedNoSymbol)
                    ->color('danger')
                    ->authorize('update')
                    ->visible(fn (ClassType $record): bool => $record->is_active)
                    ->requiresConfirmation()
                    ->modalHeading(fn (ClassType $record): string => "Desactivar {$record->name}")
                    ->modalDescription('No se podrá usar en horarios nuevos.')
                    ->successNotificationTitle('Tipo de clase desactivado')
                    ->action(function (Action $action, ClassType $record, DeactivateClassType $deactivateClassType): void {
                        self::attempt(fn () => $deactivateClassType->handle($record));
                        $action->success();
                    }),
                Action::make('reactivate')
                    ->label('Reactivar')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->authorize('update')
                    ->visible(fn (ClassType $record): bool => ! $record->is_active)
                    ->successNotificationTitle('Tipo de clase reactivado')
                    ->action(function (Action $action, ClassType $record): void {
                        $record->update(['is_active' => true]);
                        $action->success();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageClassTypes::route('/')];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{name: string, description: string, durationMinutes: int, difficulty: Difficulty}
     */
    public static function attributes(array $data): array
    {
        return [
            'name' => trim($data['name']),
            'description' => $data['description'] ?? '',
            'durationMinutes' => (int) $data['duration_minutes'],
            'difficulty' => $data['difficulty'],
        ];
    }
}
