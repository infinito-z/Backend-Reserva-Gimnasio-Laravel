<?php

declare(strict_types=1);

namespace App\Actions;

use App\Exceptions\BusinessRuleException;
use App\Models\Space;
use Illuminate\Support\Facades\DB;

/** Conserva las reservas del espacio. Sus clases deben terminarse antes, porque seguirían repitiéndose. */
class DeactivateSpace
{
    public function handle(Space $space): void
    {
        DB::transaction(function () use ($space): void {
            $current = Space::lockForUpdate()->findOrFail($space->id);

            if ($current->classSchedules()->active()->exists()) {
                throw new BusinessRuleException('El espacio tiene clases en su horario semanal. Termínalas antes de desactivarlo');
            }

            $current->deactivate();
        });
    }
}
