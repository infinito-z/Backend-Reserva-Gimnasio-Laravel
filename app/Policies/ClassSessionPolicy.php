<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Support\CurrentGym;

/** Recepción resuelve el día a día: cancela una fecha o cambia quién la dicta. */
class ClassSessionPolicy
{
    public function __construct(private readonly CurrentGym $currentGym) {}

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user): bool
    {
        return true;
    }

    public function cancel(User $user): bool
    {
        return $this->currentGym->role()->isFrontDesk();
    }

    public function changeInstructor(User $user): bool
    {
        return $this->currentGym->role()->isFrontDesk();
    }
}
