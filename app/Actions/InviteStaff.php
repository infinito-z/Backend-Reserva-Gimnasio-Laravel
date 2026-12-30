<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\GymRole;
use App\Models\Invitation;
use App\Notifications\StaffInvitation;
use App\Support\CurrentGym;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

class InviteStaff
{
    private const DAYS = 7;

    public function __construct(private readonly CurrentGym $currentGym) {}

    /** Una invitación nueva reemplaza a las pendientes para ese correo. */
    public function handle(string $email, GymRole $role): Invitation
    {
        $token = Str::random(48);

        return DB::transaction(function () use ($email, $role, $token): Invitation {
            Invitation::whereNull('accepted_at')->where('email', $email)->delete();

            $invitation = Invitation::create([
                'email' => $email,
                'role' => $role,
                'token_hash' => Invitation::hashToken($token),
                'expires_at' => now()->addDays(self::DAYS),
            ]);

            // Dentro de la transacción: si el correo no sale, la invitación no queda guardada.
            Notification::route('mail', $email)->notify(new StaffInvitation($this->currentGym->get()->name, $token));

            return $invitation;
        });
    }
}
