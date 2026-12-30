<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\GymRole;
use App\Models\User;
use App\Support\CurrentGym;

class SpacePolicy
{
    public function __construct(private readonly CurrentGym $currentGym) {}

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function update(User $user): bool
    {
        return $this->currentGym->role() === GymRole::Admin;
    }

    public function create(User $user): bool
    {
        return $this->currentGym->role() === GymRole::Admin;
    }

    public function delete(User $user): bool
    {
        return $this->currentGym->role() === GymRole::Admin;
    }
}
