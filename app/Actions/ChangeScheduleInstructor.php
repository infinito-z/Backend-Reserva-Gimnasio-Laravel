<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\ClassSchedule;
use App\Models\ClassSession;
use App\Models\Space;
use Illuminate\Support\Facades\DB;

/** Cambia el instructor desde ahora. Respeta las fechas en que ya había un reemplazo. */
class ChangeScheduleInstructor
{
    public function __construct(private readonly EnsureInstructor $ensureInstructor) {}

    public function handle(ClassSchedule $schedule, string $instructorId): void
    {
        $this->ensureInstructor->handle($instructorId);

        DB::transaction(function () use ($schedule, $instructorId): void {
            // Evita que la generación diaria use al instructor anterior mientras se cambia.
            Space::lockForUpdate()->findOrFail($schedule->space_id);

            $schedule->sessions()->upcoming()->where('instructor_id', $schedule->instructor_id)->get()
                ->each(fn (ClassSession $session) => $session->update(['instructor_id' => $instructorId]));
            $schedule->update(['instructor_id' => $instructorId]);
        });
    }
}
