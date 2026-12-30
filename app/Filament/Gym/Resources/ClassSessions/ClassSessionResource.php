<?php

declare(strict_types=1);

namespace App\Filament\Gym\Resources\ClassSessions;

use App\Actions\CancelClassSession;
use App\Actions\ChangeSessionInstructor;
use App\Actions\EnrollInClass;
use App\Enums\EnrollmentStatus;
use App\Filament\Gym\MemberSelect;
use App\Filament\Gym\Resources\Enrollments\EnrollmentResource;
use App\Filament\RunsBusinessActions;
use App\Models\ClassSession;
use App\Models\ClassType;
use App\Models\Enrollment;
use App\Support\CurrentGym;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

/** Las clases, fecha por fecha. Se crean desde el horario semanal. */
class ClassSessionResource extends Resource
{
    use RunsBusinessActions;

    protected static ?string $model = ClassSession::class;

    protected static bool $isScopedToTenant = false;

    protected static ?string $slug = 'clases';

    protected static ?string $modelLabel = 'clase';

    protected static ?string $pluralModelLabel = 'clases';

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $navigationLabel = 'Clases';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    /** @return Builder<ClassSession> */
    public static function getEloquentQuery(): Builder
    {
        return ClassSession::with(['classType', 'space', 'instructor'])->withEnrollmentCounts();
    }

    public static function table(Table $table): Table
    {
        $timezone = app(CurrentGym::class)->get()->timezone;

        return $table
            ->defaultSort('starts_at')
            ->columns([
                TextColumn::make('starts_at')->label('Inicio')->dateTime('d/m/Y H:i')->timezone($timezone)->sortable(),
                TextColumn::make('classType.name')->label('Clase')->searchable(),
                TextColumn::make('instructor.name')->label('Instructor')->searchable(),
                TextColumn::make('space.name')->label('Espacio')->searchable(),
                TextColumn::make('confirmed_count')->label('Inscritos')
                    ->formatStateUsing(fn (int $state, ClassSession $record): string => "{$state} de {$record->capacity}")
                    ->description(fn (ClassSession $record): ?string => $record->getAttribute('waitlisted_count') > 0 ? "{$record->getAttribute('waitlisted_count')} en espera" : null),
                TextColumn::make('status')->label('Estado')->badge(),
            ])
            ->filters([
                Filter::make('upcoming')->label('Solo próximas')->default()
                    ->query(fn (Builder $query) => $query->where('ends_at', '>', now())),
                SelectFilter::make('class_type_id')->label('Clase')
                    ->options(fn (): array => ClassType::orderBy('name')->pluck('name', 'id')->all()),
            ])
            ->recordActions([
                Action::make('enroll')
                    ->label('Inscribir')
                    ->icon(Heroicon::OutlinedUserPlus)
                    ->authorize(fn (): bool => Gate::allows('create', Enrollment::class))
                    ->visible(fn (ClassSession $record): bool => $record->isOpen())
                    ->modalHeading('Inscribir a una persona')
                    ->modalDescription('Si no quedan cupos, pasa al final de la lista de espera.')
                    ->schema([MemberSelect::make('user_id')])
                    ->action(function (ClassSession $record, array $data, EnrollInClass $enrollInClass): void {
                        $enrollment = self::attempt(fn (): Enrollment => $enrollInClass->handle($record, $data['user_id']));

                        $enrollment->status === EnrollmentStatus::Confirmed
                            ? Notification::make()->success()->title('Persona inscrita')->send()
                            : Notification::make()->warning()->title('Sin cupos: quedó en la lista de espera')->send();
                    }),
                ActionGroup::make([
                    Action::make('enrollments')
                        ->label('Ver inscritos')
                        ->icon(Heroicon::OutlinedUsers)
                        ->authorize(fn (): bool => Gate::allows('viewAny', Enrollment::class))
                        ->url(fn (ClassSession $record): string => EnrollmentResource::getUrl(parameters: ['filters' => ['class_session_id' => ['value' => $record->id]]])),
                    Action::make('changeInstructor')
                        ->label('Cambiar instructor')
                        ->icon(Heroicon::OutlinedArrowsRightLeft)
                        ->authorize('changeInstructor')
                        ->visible(fn (ClassSession $record): bool => $record->isOpen())
                        ->modalDescription('Solo para esta fecha.')
                        ->fillForm(fn (ClassSession $record): array => ['instructor_id' => $record->instructor_id])
                        ->schema([MemberSelect::instructor()])
                        ->successNotificationTitle('Instructor cambiado')
                        ->action(function (Action $action, ClassSession $record, array $data, ChangeSessionInstructor $changeSessionInstructor): void {
                            self::attempt(fn () => $changeSessionInstructor->handle($record, $data['instructor_id']));
                            $action->success();
                        }),
                    Action::make('cancel')
                        ->label('Cancelar clase')
                        ->icon(Heroicon::OutlinedXCircle)
                        ->color('danger')
                        ->authorize('cancel')
                        ->visible(fn (ClassSession $record): bool => $record->isOpen())
                        ->requiresConfirmation()
                        ->modalHeading('Cancelar clase')
                        ->modalDescription(fn (ClassSession $record): string => 'Solo esta fecha. Personas inscritas o en espera: '.$record->enrollments()->current()->count().'. No se puede deshacer.')
                        ->modalSubmitActionLabel('Sí, cancelar')
                        ->modalCancelActionLabel('Volver')
                        ->successNotificationTitle('Clase cancelada')
                        ->action(function (Action $action, ClassSession $record, CancelClassSession $cancelClassSession): void {
                            self::attempt(fn () => $cancelClassSession->handle($record));
                            $action->success();
                        }),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageClassSessions::route('/')];
    }
}
