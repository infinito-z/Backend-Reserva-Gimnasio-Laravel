<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\GymRole;
use App\Models\GymMember;
use App\Models\User;
use App\Support\CurrentGym;

class GymMemberPolicy
{
    public function __construct(private readonly CurrentGym $currentGym) {}

    public function viewAny(User $user): bool
    {
        return $this->currentGym->role()->isFrontDesk();
    }

    /** Suspender o levantar la suspensión. Recepción, solo a socios. */
    public function suspend(User $user, GymMember $member): bool
    {
        return match ($this->currentGym->role()) {
            GymRole::Admin => true,
            GymRole::Reception => $member->role === GymRole::Member,
            default => false,
        };
    }

    public function changeRole(User $user): bool
    {
        return $this->currentGym->role() === GymRole::Admin;
    }
}
