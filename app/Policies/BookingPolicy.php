<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;
use App\Support\CurrentGym;

/** Cada quien maneja sus reservas; recepción y administración, las de todos. */
class BookingPolicy
{
    public function __construct(private readonly CurrentGym $currentGym) {}

    /** Las de cualquier persona del gimnasio. */
    public function viewAny(User $user): bool
    {
        return $this->currentGym->role()->isFrontDesk();
    }

    /** A nombre de cualquier persona del gimnasio. */
    public function create(User $user): bool
    {
        return $this->currentGym->role()->isFrontDesk();
    }

    public function view(User $user, Booking $booking): bool
    {
        return $this->manageFor($user, $booking->user_id);
    }

    public function cancel(User $user, Booking $booking): bool
    {
        return $this->manageFor($user, $booking->user_id);
    }

    /** Ver o crear reservas a nombre de una persona. */
    public function manageFor(User $user, string $userId): bool
    {
        return $userId === $user->id || $this->currentGym->role()->isFrontDesk();
    }
}
