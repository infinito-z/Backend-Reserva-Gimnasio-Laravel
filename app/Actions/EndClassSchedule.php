<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\ClassSchedule;
use App\Models\ClassSession;
use App\Models\Space;
use Illuminate\Support\Facades\DB;

/** Deja de repetir la clase y cancela sus fechas futuras. Lo ya dictado se conserva. */
class EndClassSchedule
{
    public function __construct(private readonly CancelClassSession $cancelClassSession) {}

    public function handle(ClassSchedule $schedule): void
    {
        DB::transaction(function () use ($schedule): void {
            // Evita que la generación diaria cree sesiones mientras se termina el horario.
            Space::lockForUpdate()->findOrFail($schedule->space_id);

            $schedule->update(['is_active' => false]);
            $schedule->sessions()->upcoming()->get()
                ->each(fn (ClassSession $session) => $this->cancelClassSession->handle($session));
        });
    }
}
