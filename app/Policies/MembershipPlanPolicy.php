<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\GymRole;
use App\Models\User;
use App\Support\CurrentGym;

/** Qué planes vende el gimnasio y a qué precio lo decide administración. */
class MembershipPlanPolicy
{
    public function __construct(private readonly CurrentGym $currentGym) {}

    /** En el panel. La API muestra a todos los planes activos. */
    public function viewAny(User $user): bool
    {
        return $this->currentGym->role()->isFrontDesk();
    }

    public function create(User $user): bool
    {
        return $this->currentGym->role() === GymRole::Admin;
    }

    public function update(User $user): bool
    {
        return $this->currentGym->role() === GymRole::Admin;
    }
}
