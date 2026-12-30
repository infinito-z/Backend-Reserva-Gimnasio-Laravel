<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\GymRole;
use App\Exceptions\BusinessRuleException;
use App\Models\Gym;
use App\Models\GymMember;

/**
 * Impide que un gimnasio se quede sin administrador. Debe llamarse dentro de una transacción.
 */
class EnsureAdminRemains
{
    public function without(GymMember $member): void
    {
        // Pone en fila los cambios del gimnasio: dos administradores no pueden quitarse a la vez.
        Gym::whereKey($member->gym_id)->lockForUpdate()->firstOrFail();

        $admins = GymMember::active()
            ->where('role', GymRole::Admin)
            ->lockForUpdate()
            ->pluck('id');

        if ($admins->all() === [$member->id]) {
            throw new BusinessRuleException('El gimnasio debe tener al menos un administrador');
        }
    }
}
