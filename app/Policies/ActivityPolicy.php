<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\GymRole;
use App\Models\User;
use App\Support\CurrentGym;

/** Nadie puede cambiar ni borrar el registro: por eso no hay más permisos. */
class ActivityPolicy
{
    public function __construct(private readonly CurrentGym $currentGym) {}

    public function viewAny(User $user): bool
    {
        return $this->currentGym->role() === GymRole::Admin;
    }
}
