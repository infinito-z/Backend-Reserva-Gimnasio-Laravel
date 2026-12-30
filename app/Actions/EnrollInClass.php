<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\EnrollmentStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\ClassSession;
use App\Models\Enrollment;
use Illuminate\Support\Facades\DB;

/** Inscribe a una persona. Si no quedan cupos, la pone al final de la lista de espera. */
class EnrollInClass
{
    public function __construct(private readonly EnsureCanReserve $ensureCanReserve) {}

    public function handle(ClassSession $session, string $userId): Enrollment
    {
        return DB::transaction(function () use ($session, $userId): Enrollment {
            // Pone en fila las inscripciones de una misma sesión. Debe ser la primera consulta de la transacción:
            // así el conteo de cupos ya ve lo que confirmó la petición anterior.
            $session = ClassSession::lockForUpdate()->findOrFail($session->id);

            if (! $session->isOpen()) {
                throw new BusinessRuleException('La clase ya empezó o está cancelada');
            }

            // Antes de cualquier otra lectura: también bloquea a la persona.
            $this->ensureCanReserve->handle($userId, $session->starts_at);

            $enrollment = $session->enrollments()->firstOrNew(['user_id' => $userId]);

            if ($enrollment->exists && $enrollment->status !== EnrollmentStatus::Cancelled) {
                throw new BusinessRuleException('Ya hay una inscripción en esta clase');
            }

            $hasSpot = $session->enrollments()->where('status', EnrollmentStatus::Confirmed)->count() < $session->capacity;

            $enrollment->fill([
                'status' => $hasSpot ? EnrollmentStatus::Confirmed : EnrollmentStatus::Waitlisted,
                'waitlist_order' => $hasSpot ? null : (int) $session->enrollments()->max('waitlist_order') + 1,
            ])->save();

            return $enrollment;
        });
    }
}
