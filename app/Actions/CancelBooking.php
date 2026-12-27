<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\BookingStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Booking;
use Illuminate\Support\Facades\DB;

class CancelBooking
{
    public function handle(Booking $booking): void
    {
        DB::transaction(function () use ($booking): void {
            // Relee con bloqueo: el estado pudo cambiar desde que se cargó.
            $current = Booking::lockForUpdate()->findOrFail($booking->id);

            if (in_array($current->status, [BookingStatus::Completed, BookingStatus::Cancelled], true)) {
                throw new BusinessRuleException('No se puede cancelar una reserva completada o ya cancelada');
            }

            $current->update(['status' => BookingStatus::Cancelled]);
        });
    }
}
