<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\GymRole;
use App\Exceptions\BusinessRuleException;
use App\Models\GymMember;
use App\Models\User;

class JoinGym
{
    /** Si ya pertenece, no cambia su rol ni levanta una suspensión. */
    public function handle(User $user): GymMember
    {
        if (! $user->hasVerifiedEmail()) {
            throw new BusinessRuleException('Confirma tu correo antes de unirte a un gimnasio');
        }

        return GymMember::createOrFirst(['user_id' => $user->id], ['role' => GymRole::Member]);
    }
}
