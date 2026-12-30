<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\EnrollmentStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\ClassSession;
use App\Models\Enrollment;
use App\Models\GymMember;
use Illuminate\Support\Facades\DB;

/** Retira a una persona. Si tenía cupo, pasa al primero de la lista de espera. */
class CancelEnrollment
{
    public function handle(Enrollment $enrollment): void
    {
        DB::transaction(function () use ($enrollment): void {
            // El mismo bloqueo que al inscribirse: nadie puede tomar el cupo antes que la lista de espera.
            $session = ClassSession::lockForUpdate()->findOrFail($enrollment->class_session_id);
            $current = $session->enrollments()->findOrFail($enrollment->id);

            if ($current->status === EnrollmentStatus::Cancelled) {
                throw new BusinessRuleException('La inscripción ya está cancelada');
            }

            if (! $session->isOpen()) {
                throw new BusinessRuleException('La clase ya empezó o está cancelada');
            }

            $hadSpot = $current->status === EnrollmentStatus::Confirmed;
            $current->update(['status' => EnrollmentStatus::Cancelled, 'waitlist_order' => null]);

            if ($hadSpot) {
                $this->giveSpotToNextInLine($session);
            }
        });
    }

    /** Salta a quien está suspendido o sin membresía para ese día, que conserva su lugar por si vuelve. */
    private function giveSpotToNextInLine(ClassSession $session): void
    {
        $session->enrollments()
            ->where('status', EnrollmentStatus::Waitlisted)
            ->whereIn('user_id', GymMember::active()->allowedOn($session->local_date)->select('user_id'))
            ->orderBy('waitlist_order')
            ->first()
            ?->update(['status' => EnrollmentStatus::Confirmed, 'waitlist_order' => null]);
    }
}
