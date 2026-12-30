<?php

declare(strict_types=1);

namespace App\Filament\Gym\Resources\Enrollments;

use App\Actions\CancelEnrollment;
use App\Enums\EnrollmentStatus;
use App\Filament\RunsBusinessActions;
use App\Models\ClassSession;
use App\Models\Enrollment;
use App\Support\CurrentGym;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Quién va a cada clase. Se inscribe desde la clase. */
class EnrollmentResource extends Resource
{
    use RunsBusinessActions;

    protected static ?string $model = Enrollment::class;

    protected static bool $isScopedToTenant = false;

    protected static ?string $slug = 'inscripciones';

    protected static ?string $modelLabel = 'inscripción';

    protected static ?string $pluralModelLabel = 'inscripciones';

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $navigationLabel = 'Inscripciones';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    /** @return Builder<Enrollment> */
    public static function getEloquentQuery(): Builder
    {
        return Enrollment::withWaitlistPosition()->with(['user', 'session' => ['classType', 'space']]);
    }

    public static function table(Table $table): Table
    {
        $timezone = app(CurrentGym::class)->get()->timezone;

        return $table
            // Primero quienes tienen cupo y luego la lista de espera, en su orden.
            ->defaultSort(fn (Builder $query) => $query
                ->orderByDesc(ClassSession::select('starts_at')->whereColumn('class_sessions.id', 'enrollments.class_session_id'))
                ->orderBy('class_session_id')
                ->orderBy('waitlist_order')
                ->orderBy('updated_at'))
            ->columns([
                TextColumn::make('user.name')->label('Persona')->searchable()->description(fn (Enrollment $record): string => $record->user->email),
                TextColumn::make('session.classType.name')->label('Clase')->description(fn (Enrollment $record): string => $record->session->space->name),
                TextColumn::make('session.starts_at')->label('Inicio')->dateTime('d/m/Y H:i')->timezone($timezone),
                TextColumn::make('status')->label('Estado')->badge()
                    ->formatStateUsing(fn (Enrollment $record): string => $record->status->getLabel().($record->waitlistPosition() === null ? '' : ": puesto {$record->waitlistPosition()}")),
            ])
            ->filters([
                SelectFilter::make('class_session_id')->label('Clase')->searchable()->options(fn (): array => self::sessionOptions($timezone)),
                SelectFilter::make('status')->label('Estado')->multiple()->options(EnrollmentStatus::class)
                    ->default([EnrollmentStatus::Confirmed->value, EnrollmentStatus::Waitlisted->value]),
            ])
            ->recordActions([
                Action::make('cancel')
                    ->label('Retirar')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->authorize('cancel')
                    ->visible(fn (Enrollment $record): bool => $record->status !== EnrollmentStatus::Cancelled && $record->session->isOpen())
                    ->requiresConfirmation()
                    ->modalHeading('Retirar de la clase')
                    ->modalDescription('Si tenía cupo, pasa a la primera persona en espera.')
                    ->modalSubmitActionLabel('Sí, retirar')
                    ->modalCancelActionLabel('Volver')
                    ->successNotificationTitle('Inscripción cancelada')
                    ->action(function (Action $action, Enrollment $record, CancelEnrollment $cancelEnrollment): void {
                        self::attempt(fn () => $cancelEnrollment->handle($record));
                        $action->success();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageEnrollments::route('/')];
    }

    /**
     * Clases recientes y próximas.
     *
     * @return array<string, string>
     */
    private static function sessionOptions(string $timezone): array
    {
        return ClassSession::with('classType')->where('starts_at', '>', now()->subWeeks(2))->orderBy('starts_at')->get()
            ->mapWithKeys(fn (ClassSession $session): array => [$session->id => $session->starts_at->setTimezone($timezone)->format('d/m/Y H:i').' · '.$session->classType->name])
            ->all();
    }
}
