<?php

declare(strict_types=1);

namespace App\Filament\Gym\Resources\ClassSchedules;

use App\Actions\ChangeScheduleInstructor;
use App\Actions\EndClassSchedule;
use App\Filament\Gym\MemberSelect;
use App\Filament\RunsBusinessActions;
use App\Models\ClassSchedule;
use App\Models\ClassType;
use App\Models\Space;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ClassScheduleResource extends Resource
{
    use RunsBusinessActions;

    protected static ?string $model = ClassSchedule::class;

    protected static bool $isScopedToTenant = false;

    protected static ?string $slug = 'horario';

    protected static ?string $modelLabel = 'horario';

    protected static ?string $pluralModelLabel = 'horarios semanales';

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $navigationLabel = 'Horario semanal';

    protected static ?int $navigationSort = 6;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Select::make('class_type_id')->label('Tipo de clase')->required()
                ->options(fn (): array => ClassType::active()->orderBy('name')->get()
                    ->mapWithKeys(fn (ClassType $type): array => [$type->id => "{$type->name} ({$type->duration_minutes} min)"])->all())
                ->noOptionsMessage('Primero crea un tipo de clase')
                ->native(false),
            MemberSelect::instructor(),
            Select::make('weekday')->label('Día')->options(ClassSchedule::WEEKDAYS)->required(),
            TextInput::make('start_time')->label('Hora de inicio')->type('time')->required()->rule('date_format:H:i')
                ->validationMessages(['date_format' => 'Usa el formato HH:MM']),
            Select::make('space_id')->label('Espacio')->required()
                ->options(fn (): array => Space::active()->orderBy('name')->get()
                    ->mapWithKeys(fn (Space $space): array => [$space->id => "{$space->name} ({$space->capacity} personas)"])->all()),
            TextInput::make('capacity')->label('Cupos')->integer()->minValue(1)->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['classType', 'space', 'instructor']))
            ->defaultSort(fn (Builder $query) => $query->orderBy('weekday')->orderBy('start_time'))
            ->columns([
                TextColumn::make('weekday')->label('Día')->formatStateUsing(fn (int $state): string => ClassSchedule::WEEKDAYS[$state]),
                TextColumn::make('start_time')->label('Hora')->description(fn (ClassSchedule $record): string => "{$record->duration_minutes} min"),
                TextColumn::make('classType.name')->label('Clase')->searchable(),
                TextColumn::make('instructor.name')->label('Instructor')->searchable(),
                TextColumn::make('space.name')->label('Espacio')->searchable(),
                TextColumn::make('capacity')->label('Cupos'),
            ])
            ->filters([
                TernaryFilter::make('is_active')->label('Vigentes')->default(true),
                SelectFilter::make('weekday')->label('Día')->options(ClassSchedule::WEEKDAYS),
            ])
            ->recordActions([
                Action::make('changeInstructor')
                    ->label('Cambiar instructor')
                    ->icon(Heroicon::OutlinedArrowsRightLeft)
                    ->authorize('update')
                    ->visible(fn (ClassSchedule $record): bool => $record->is_active)
                    ->modalDescription('Cambia todas las fechas futuras, salvo las que ya tienen un reemplazo.')
                    ->fillForm(fn (ClassSchedule $record): array => ['instructor_id' => $record->instructor_id])
                    ->schema([MemberSelect::instructor()])
                    ->successNotificationTitle('Instructor cambiado')
                    ->action(function (Action $action, ClassSchedule $record, array $data, ChangeScheduleInstructor $changeScheduleInstructor): void {
                        self::attempt(fn () => $changeScheduleInstructor->handle($record, $data['instructor_id']));
                        $action->success();
                    }),
                Action::make('end')
                    ->label('Terminar')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->authorize('update')
                    ->visible(fn (ClassSchedule $record): bool => $record->is_active)
                    ->requiresConfirmation()
                    ->modalHeading('Terminar horario')
                    ->modalDescription('Cancela todas sus fechas futuras, también las que tienen personas inscritas. No se puede deshacer.')
                    ->modalSubmitActionLabel('Sí, terminar')
                    ->modalCancelActionLabel('Volver')
                    ->successNotificationTitle('Horario terminado')
                    ->action(function (Action $action, ClassSchedule $record, EndClassSchedule $endClassSchedule): void {
                        self::attempt(fn () => $endClassSchedule->handle($record));
                        $action->success();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageClassSchedules::route('/')];
    }
}
