<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\BookingStatus;
use App\Enums\GymRole;
use App\Exceptions\BusinessRuleException;
use App\Models\Booking;
use App\Models\Enrollment;
use App\Models\GymMember;
use App\Models\Membership;
use App\Support\CurrentGym;
use Closure;

/**
 * Cancela las clases y reservas futuras de un socio en días que su membresía ya no cubre. Los cupos pasan a la lista de espera.
 *
 * Llamar después de confirmar el cambio de membresía, sin transacción abierta: cada cancelación bloquea su sesión,
 * y hacerlo con la persona bloqueada invertiría el orden de los bloqueos.
 */
class ReleaseUncoveredReservations
{
    public function __construct(
        private readonly CurrentGym $currentGym,
        private readonly CancelEnrollment $cancelEnrollment,
        private readonly CancelBooking $cancelBooking,
    ) {}

    public function handle(string $userId): void
    {
        if (GymMember::where('user_id', $userId)->where('role', GymRole::Member)->doesntExist()) {
            return;
        }

        Enrollment::current()->where('user_id', $userId)
            ->whereHas('session', fn ($query) => $query->upcoming())
            ->with('session')
            ->get()
            ->reject(fn (Enrollment $enrollment): bool => $this->isCovered($userId, $enrollment->session->local_date))
            ->each(fn (Enrollment $enrollment) => $this->ignoringLateChanges(fn () => $this->cancelEnrollment->handle($enrollment)));

        $timezone = $this->currentGym->get()->timezone;

        Booking::where('user_id', $userId)->whereIn('status', BookingStatus::occupying())->where('starts_at', '>', now())
            ->get()
            ->reject(fn (Booking $booking): bool => $this->isCovered($userId, $booking->starts_at->setTimezone($timezone)->toDateString()))
            ->each(fn (Booking $booking) => $this->ignoringLateChanges(fn () => $this->cancelBooking->handle($booking)));
    }

    private function isCovered(string $userId, string $date): bool
    {
        return Membership::covering($date)->where('user_id', $userId)->exists();
    }

    /** Alguien pudo cancelarla, o pudo empezar, entre la consulta y la cancelación. */
    private function ignoringLateChanges(Closure $cancel): void
    {
        try {
            $cancel();
        } catch (BusinessRuleException) {
        }
    }
}
