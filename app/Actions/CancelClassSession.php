<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\ClassSessionStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\ClassSession;
use Illuminate\Support\Facades\DB;

/** Solo esa fecha. Las inscripciones se conservan: muestran quién iba a asistir. */
class CancelClassSession
{
    public function handle(ClassSession $session): void
    {
        DB::transaction(function () use ($session): void {
            $current = ClassSession::lockForUpdate()->findOrFail($session->id);

            if (! $current->isOpen()) {
                throw new BusinessRuleException('La clase ya empezó o está cancelada');
            }

            $current->update(['status' => ClassSessionStatus::Cancelled]);
        });
    }
}
