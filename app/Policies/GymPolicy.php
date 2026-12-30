<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

/** Los gimnasios los maneja quien administra la plataforma, no su propio personal. */
class GymPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_platform_admin;
    }

    public function create(User $user): bool
    {
        return $user->is_platform_admin;
    }

    public function update(User $user): bool
    {
        return $user->is_platform_admin;
    }
}
