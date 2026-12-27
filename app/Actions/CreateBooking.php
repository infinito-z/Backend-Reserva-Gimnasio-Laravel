<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\BookingStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Booking;
use App\Models\Space;
use Carbon\CarbonImmutable;

class CreateBooking
{
    public function handle(
        string $spaceId,
        string $userId,
        CarbonImmutable $startsAt,
        CarbonImmutable $endsAt,
        ?string $notes = null,
    ): Booking {
        $space = Space::active()->find($spaceId);

        if ($space === null || $space->bookings()->occupying($startsAt, $endsAt)->exists()) {
            throw new BusinessRuleException('El espacio no está disponible en el período solicitado');
        }

        $booking = $space->bookings()->create([
            'user_id' => $userId,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'status' => BookingStatus::Confirmed,
            'notes' => $notes,
        ]);

        return $booking->setRelation('space', $space);
    }
}
