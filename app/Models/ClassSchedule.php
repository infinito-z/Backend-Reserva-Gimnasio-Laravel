<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToGym;
use App\Models\Concerns\RecordsActivity;
use Carbon\CarbonImmutable;
use Database\Factories\ClassScheduleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Una clase que se repite cada semana. Sus fechas concretas son ClassSession.
 *
 * El día, la hora, el espacio y los cupos no se editan: se termina el horario y se crea otro.
 *
 * @property-read ClassType $classType
 * @property-read Space $space
 * @property-read User $instructor
 */
#[Fillable(['class_type_id', 'space_id', 'instructor_id', 'weekday', 'start_time', 'duration_minutes', 'capacity', 'is_active'])]
class ClassSchedule extends Model
{
    /** @use HasFactory<ClassScheduleFactory> */
    use BelongsToGym, HasFactory, HasUuids, RecordsActivity;

    public const WEEKDAYS = [
        1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo',
    ];

    private const MINUTES_PER_DAY = 24 * 60;

    private const MINUTES_PER_WEEK = 7 * self::MINUTES_PER_DAY;

    /** @var array<string, mixed> */
    protected $attributes = [
        'is_active' => true,
    ];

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

    /** @return HasMany<ClassSession, $this> */
    public function sessions(): HasMany
    {
        return $this->hasMany(ClassSession::class);
    }

    public function activityLabel(): string
    {
        return implode(' · ', [
            $this->classType()->value('name'),
            $this->space()->value('name'),
            self::WEEKDAYS[$this->weekday].' '.$this->start_time,
        ]);
    }

    /** @param Builder<ClassSchedule> $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Inicio de la clase en cada fecha del gimnasio que toca, de la primera a la última inclusive.
     *
     * @return array<string, CarbonImmutable> En UTC, por fecha AAAA-MM-DD.
     */
    public function occurrencesBetween(CarbonImmutable $firstDate, CarbonImmutable $lastDate, string $timezone): array
    {
        $date = $firstDate->addDays(($this->weekday - $firstDate->dayOfWeekIso + 7) % 7);
        $occurrences = [];

        for (; $date->toDateString() <= $lastDate->toDateString(); $date = $date->addWeek()) {
            $occurrences[$date->toDateString()] = CarbonImmutable::parse("{$date->toDateString()} {$this->start_time}", $timezone)->utc();
        }

        return $occurrences;
    }

    /** Si ambos horarios se cruzan en la semana. Uno del domingo de noche puede terminar el lunes. */
    public function overlaps(self $other): bool
    {
        $gap = ($other->weekMinute() - $this->weekMinute() + self::MINUTES_PER_WEEK) % self::MINUTES_PER_WEEK;

        return $gap < $this->duration_minutes || $gap > self::MINUTES_PER_WEEK - $other->duration_minutes;
    }

    /** Minutos desde el lunes a las 00:00. */
    private function weekMinute(): int
    {
        [$hours, $minutes] = explode(':', $this->start_time);

        return ($this->weekday - 1) * self::MINUTES_PER_DAY + (int) $hours * 60 + (int) $minutes;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'weekday' => 'integer',
            'duration_minutes' => 'integer',
            'capacity' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
