<?php

declare(strict_types=1);

namespace App\Actions;

use App\Exceptions\BusinessRuleException;
use App\Models\GymMember;

/** Una clase la dicta alguien del personal: un instructor o, en gimnasios pequeños, quien administra. */
class EnsureInstructor
{
    public function handle(string $userId): void
    {
        if (GymMember::active()->staff()->where('user_id', $userId)->doesntExist()) {
            throw new BusinessRuleException('Quien dicta la clase debe ser parte del personal activo');
        }
    }
}
