<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\GymRole;
use App\Models\User;
use App\Support\CurrentGym;

/** El horario semanal lo decide administración. */
class ClassSchedulePolicy
{
    public function __construct(private readonly CurrentGym $currentGym) {}

    public function viewAny(User $user): bool
    {
        return true;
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
