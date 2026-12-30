<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Enrollment;
use App\Models\User;
use App\Support\CurrentGym;

/** Cada quien maneja sus inscripciones; recepción y administración, las de todos. */
class EnrollmentPolicy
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

    public function cancel(User $user, Enrollment $enrollment): bool
    {
        return $this->manageFor($user, $enrollment->user_id);
    }

    /** Inscribir a una persona. */
    public function manageFor(User $user, string $userId): bool
    {
        return $userId === $user->id || $this->currentGym->role()->isFrontDesk();
    }
}
