<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\ClassSessionStatus;
use App\Models\ClassSchedule;
use App\Models\ClassSession;
use App\Models\Space;
use App\Support\CurrentGym;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/** Crea las sesiones que faltan de un horario. Se puede repetir sin duplicar ni revivir las canceladas. */
class GenerateClassSessions
{
    public const WEEKS_AHEAD = 4;

    public function __construct(private readonly CurrentGym $currentGym) {}

    /** @return int Cuántas creó. */
    public function handle(ClassSchedule $schedule): int
    {
        return DB::transaction(function () use ($schedule): int {
            // El mismo bloqueo que usan las reservas, para que ninguna se cuele entre la revisión y la creación.
            $space = Space::lockForUpdate()->findOrFail($schedule->space_id);
            $schedule = ClassSchedule::active()->find($schedule->id);

            if ($schedule === null) {
                return 0;
            }

            $timezone = $this->currentGym->get()->timezone;
            $today = CarbonImmutable::now($timezone);
            $existing = $schedule->sessions()->where('local_date', '>=', $today->toDateString())->pluck('local_date')->all();
            $created = 0;

            foreach ($schedule->occurrencesBetween($today, $today->addWeeks(self::WEEKS_AHEAD), $timezone) as $date => $startsAt) {
                if (in_array($date, $existing, true) || $startsAt->isPast()) {
                    continue;
                }

                $endsAt = $startsAt->addMinutes($schedule->duration_minutes);

                // No debería ocurrir: reservas y horarios se rechazan al crearlos. Pasa si cambia la zona horaria del gimnasio.
                if ($space->bookings()->occupying($startsAt, $endsAt)->exists() || $space->classSessions()->occupying($startsAt, $endsAt)->exists()) {
                    Log::warning('Clase sin generar: el espacio está ocupado', ['class_schedule_id' => $schedule->id, 'starts_at' => $startsAt->toIso8601String()]);

                    continue;
                }

                ClassSession::create([
                    'class_schedule_id' => $schedule->id,
                    'class_type_id' => $schedule->class_type_id,
                    'space_id' => $schedule->space_id,
                    'instructor_id' => $schedule->instructor_id,
                    'local_date' => $date,
                    'starts_at' => $startsAt,
                    'ends_at' => $endsAt,
                    'capacity' => $schedule->capacity,
                    'status' => ClassSessionStatus::Scheduled,
                ]);
                $created++;
            }

            return $created;
        });
    }
}
