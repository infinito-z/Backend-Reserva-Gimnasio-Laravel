<?php

declare(strict_types=1);

namespace App\Actions;

use App\Exceptions\BusinessRuleException;
use App\Models\GymMember;
use App\Models\Invitation;
use App\Models\User;
use App\Support\CurrentGym;
use Illuminate\Support\Facades\DB;

class AcceptInvitation
{
    public function __construct(
        private readonly CurrentGym $currentGym,
        private readonly ChangeMemberRole $changeMemberRole,
    ) {}

    public function handle(string $token, User $user): GymMember
    {
        return DB::transaction(function () use ($token, $user): GymMember {
            // Con bloqueo: dos peticiones simultáneas no pueden usar el mismo enlace.
            $invitation = Invitation::forToken($token)->lockForUpdate()->first()
                ?? throw new BusinessRuleException('La invitación no es válida, ya se usó o venció');

            if ($invitation->email !== $user->email) {
                throw new BusinessRuleException('Esta invitación es para otro correo');
            }

            return $this->currentGym->run($invitation->gym, function () use ($invitation, $user): GymMember {
                $member = GymMember::createOrFirst(['user_id' => $user->id], ['role' => $invitation->role]);

                if ($member->isSuspended()) {
                    throw new BusinessRuleException('Tu acceso a este gimnasio está suspendido');
                }

                if ($member->role !== $invitation->role) {
                    $this->changeMemberRole->handle($member, $invitation->role);
                }

                $invitation->update(['accepted_at' => now()]);
                // El enlace llegó a ese correo: queda demostrado que es suyo.
                $user->markEmailAsVerified();

                return $member;
            });
        });
    }
}
