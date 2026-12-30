<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\BookingStatus;
use App\Enums\GymRole;
use App\Exceptions\BusinessRuleException;
use App\Models\Booking;
use App\Models\Enrollment;
use App\Models\Membership;
use App\Support\CurrentGym;
use Carbon\CarbonImmutable;

/**
 * Exige una membresía que cubra la fecha y con reservas libres esa semana. El personal no la necesita.
 *
 * Llamar dentro de la transacción que reserva: bloquea a la persona para que dos reservas simultáneas no superen el límite.
 */
class EnsureCanReserve
{
    public function __construct(
        private readonly CurrentGym $currentGym,
        private readonly LockActiveMember $lockActiveMember,
    ) {}

    public function handle(string $userId, CarbonImmutable $startsAt): void
    {
        if ($this->lockActiveMember->handle($userId)->role !== GymRole::Member) {
            return;
        }

        $localStart = $startsAt->setTimezone($this->currentGym->get()->timezone);
        $membership = Membership::covering($localStart->toDateString())->firstWhere('user_id', $userId)
            ?? throw new BusinessRuleException("No hay una membresía vigente para el {$localStart->format('d/m/Y')}");

        if ($membership->weekly_limit !== null && $this->reservedInWeekOf($localStart, $userId) >= $membership->weekly_limit) {
            throw new BusinessRuleException("El plan permite {$membership->weekly_limit} por semana, entre clases y espacios, y ya están usadas");
        }
    }

    /** De lunes a domingo, en la hora del gimnasio. Esperar un cupo cuenta hasta que la clase empieza. */
    private function reservedInWeekOf(CarbonImmutable $localStart, string $userId): int
    {
        $week = [$localStart->startOfWeek(CarbonImmutable::MONDAY)->utc(), $localStart->endOfWeek(CarbonImmutable::SUNDAY)->utc()];

        return Booking::where('user_id', $userId)->where('status', '!=', BookingStatus::Cancelled)->whereBetween('starts_at', $week)->count()
            + Enrollment::where('user_id', $userId)->usingSpot()->whereHas('session', fn ($query) => $query->whereBetween('starts_at', $week))->count();
    }
}
