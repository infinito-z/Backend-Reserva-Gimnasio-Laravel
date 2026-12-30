<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ClassSessionStatus;
use App\Enums\EnrollmentStatus;
use App\Models\Concerns\BelongsToGym;
use App\Models\Concerns\RecordsActivity;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\ClassSessionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Una clase en una fecha concreta. La crea GenerateClassSessions a partir de su horario.
 *
 * @property ClassSessionStatus $status
 * @property CarbonImmutable $starts_at
 * @property CarbonImmutable $ends_at
 * @property-read ClassType $classType
 * @property-read Space $space
 * @property-read User $instructor
 */
#[Fillable(['class_schedule_id', 'class_type_id', 'space_id', 'instructor_id', 'local_date', 'starts_at', 'ends_at', 'capacity', 'status'])]
class ClassSession extends Model
{
    /** @use HasFactory<ClassSessionFactory> */
    use BelongsToGym, HasFactory, HasUuids, RecordsActivity;

    /** @return BelongsTo<ClassSchedule, $this> */
    public function schedule(): BelongsTo
    {
        return $this->belongsTo(ClassSchedule::class, 'class_schedule_id');
    }

    /** @return BelongsTo<ClassType, $this> */
    public function classType(): BelongsTo
    {
        return $this->belongsTo(ClassType::class);
    }

    /** @return BelongsTo<Space, $this> */
    public function space(): BelongsTo
    {
        return $this->belongsTo(Space::class);
    }

    /** @return BelongsTo<User, $this> */
    public function instructor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }

    /** @return HasMany<Enrollment, $this> */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function activityLabel(): string
    {
        return implode(' · ', [
            $this->classType()->value('name'),
            $this->space()->value('name'),
            $this->starts_at->setTimezone((string) $this->gym()->value('timezone'))->format('d/m/Y H:i'),
        ]);
    }

    /** Si aún admite cambios e inscripciones. */
    public function isOpen(): bool
    {
        return $this->status === ClassSessionStatus::Scheduled && $this->starts_at->isFuture();
    }

    /** @param Builder<ClassSession> $query */
    public function scopeUpcoming(Builder $query): void
    {
        $query->where('status', ClassSessionStatus::Scheduled)->where('starts_at', '>', now());
    }

    /**
     * Sesiones programadas que se cruzan con el período. Dos seguidas no se cruzan.
     *
     * @param  Builder<ClassSession>  $query
     */
    public function scopeOccupying(Builder $query, CarbonInterface $startsAt, CarbonInterface $endsAt): void
    {
        $query->where('status', ClassSessionStatus::Scheduled)
            ->where('starts_at', '<', $endsAt)
            ->where('ends_at', '>', $startsAt);
    }

    /**
     * Agrega cuántas personas tienen cupo y cuántas esperan.
     *
     * @param  Builder<ClassSession>  $query
     */
    public function scopeWithEnrollmentCounts(Builder $query): void
    {
        $query->withCount([
            'enrollments as confirmed_count' => fn (Builder $query) => $query->where('status', EnrollmentStatus::Confirmed),
            'enrollments as waitlisted_count' => fn (Builder $query) => $query->where('status', EnrollmentStatus::Waitlisted),
        ]);
    }

    /** Las genera el sistema cada semana: registrarlas taparía lo que hacen las personas. */
    protected function recordsCreation(): bool
    {
        return false;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'capacity' => 'integer',
            'status' => ClassSessionStatus::class,
        ];
    }
}
