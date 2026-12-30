<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\GymRole;
use App\Models\User;
use App\Support\CurrentGym;

class MembershipPolicy
{
    public function __construct(private readonly CurrentGym $currentGym) {}

    /** Las de cualquier persona del gimnasio, con sus pagos. */
    public function viewAny(User $user): bool
    {
        return $this->currentGym->role()->isFrontDesk();
    }

    /** Registrar un pago. */
    public function create(User $user): bool
    {
        return $this->currentGym->role()->isFrontDesk();
    }

    /** Congelar o reanudar. */
    public function freeze(User $user): bool
    {
        return $this->currentGym->role()->isFrontDesk();
    }

    /** Anula también el pago. Recepción, que recibe el dinero, no puede. */
    public function cancel(User $user): bool
    {
        return $this->currentGym->role() === GymRole::Admin;
    }
}
