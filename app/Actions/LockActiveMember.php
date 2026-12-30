<?php

declare(strict_types=1);

namespace App\Actions;

use App\Exceptions\BusinessRuleException;
use App\Models\GymMember;

/**
 * Pone en fila lo que cambia o consume la membresía de una persona. Llamar dentro de una transacción.
 *
 * Si también se bloquea un espacio o una sesión, ese bloqueo va antes. Un orden distinto causaría interbloqueos.
 */
class LockActiveMember
{
    public function handle(string $userId): GymMember
    {
        return GymMember::active()->lockForUpdate()->firstWhere('user_id', $userId)
            ?? throw new BusinessRuleException('La persona no pertenece a este gimnasio o está suspendida');
    }
}
