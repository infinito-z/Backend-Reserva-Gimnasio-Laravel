<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\BookingStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Booking;
use App\Models\GymMember;
use App\Models\Space;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class CreateBooking
{
    public function __construct(private readonly FindOccupiedPeriods $findOccupiedPeriods) {}

    public function handle(
        string $spaceId,
        string $userId,
        CarbonImmutable $startsAt,
        CarbonImmutable $endsAt,
        ?string $notes = null,
    ): Booking {
        if (GymMember::active()->where('user_id', $userId)->doesntExist()) {
            throw new BusinessRuleException('La persona no pertenece a este gimnasio o está suspendida');
        }

        return DB::transaction(function () use ($spaceId, $userId, $startsAt, $endsAt, $notes): Booking {
            // El bloqueo pone en fila las reservas y horarios de clase de un mismo espacio. Debe ser la primera consulta de la transacción:
            // así la búsqueda de cruces ya ve lo que confirmó la petición anterior.
            $space = Space::active()->lockForUpdate()->find($spaceId);

            if ($space === null || $this->findOccupiedPeriods->handle($startsAt, $endsAt, $space->id)->isNotEmpty()) {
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
        });
    }
}
