<?php

declare(strict_types=1);

namespace App\Actions;

use App\Exceptions\BusinessRuleException;
use App\Models\Booking;
use App\Models\ClassSchedule;
use App\Models\ClassType;
use App\Models\Space;
use App\Support\CurrentGym;
use Illuminate\Support\Facades\DB;

class CreateClassSchedule
{
    public function __construct(
        private readonly CurrentGym $currentGym,
        private readonly EnsureInstructor $ensureInstructor,
        private readonly GenerateClassSessions $generateClassSessions,
    ) {}

    /**
     * @param  int  $weekday  De 1 (lunes) a 7 (domingo).
     * @param  string  $startTime  HH:MM, en la hora del gimnasio.
     */
    public function handle(string $classTypeId, string $spaceId, string $instructorId, int $weekday, string $startTime, int $capacity): ClassSchedule
    {
        $this->ensureInstructor->handle($instructorId);

        return DB::transaction(function () use ($classTypeId, $spaceId, $instructorId, $weekday, $startTime, $capacity): ClassSchedule {
            // Primera consulta de la transacción, como en CreateBooking: pone en fila todo lo que pide este espacio.
            $space = Space::active()->lockForUpdate()->find($spaceId)
                ?? throw new BusinessRuleException('El espacio no está activo');
            $classType = ClassType::active()->lockForUpdate()->find($classTypeId)
                ?? throw new BusinessRuleException('El tipo de clase no está activo');

            if ($capacity > $space->capacity) {
                throw new BusinessRuleException("Los cupos no pueden superar la capacidad del espacio ({$space->capacity})");
            }

            $schedule = new ClassSchedule([
                'class_type_id' => $classType->id,
                'space_id' => $space->id,
                'instructor_id' => $instructorId,
                'weekday' => $weekday,
                'start_time' => $startTime,
                'duration_minutes' => $classType->duration_minutes,
                'capacity' => $capacity,
            ]);

            $this->ensureSpaceIsFree($space, $schedule);
            $schedule->save();
            $this->generateClassSessions->handle($schedule);

            return $schedule;
        });
    }

    /** Revisa los demás horarios y todas las reservas futuras, no solo las próximas 4 semanas. */
    private function ensureSpaceIsFree(Space $space, ClassSchedule $schedule): void
    {
        foreach ($space->classSchedules()->active()->with('classType')->get() as $other) {
            if ($schedule->overlaps($other)) {
                throw new BusinessRuleException("El espacio ya tiene {$other->classType->name} el ".mb_strtolower(ClassSchedule::WEEKDAYS[$other->weekday])." a las {$other->start_time}");
            }
        }

        $timezone = $this->currentGym->get()->timezone;

        $space->bookings()->occupying(now(), now()->addYears(100))->orderBy('starts_at')->get()
            ->each(function (Booking $booking) use ($schedule, $timezone): void {
                $firstDate = $booking->starts_at->setTimezone($timezone)->subDay();

                foreach ($schedule->occurrencesBetween($firstDate, $booking->ends_at->setTimezone($timezone), $timezone) as $startsAt) {
                    if ($startsAt->isFuture() && $startsAt < $booking->ends_at && $startsAt->addMinutes($schedule->duration_minutes) > $booking->starts_at) {
                        throw new BusinessRuleException('El espacio tiene una reserva que se cruza el '.$booking->starts_at->setTimezone($timezone)->format('d/m/Y \a \l\a\s H:i'));
                    }
                }
            });
    }
}
