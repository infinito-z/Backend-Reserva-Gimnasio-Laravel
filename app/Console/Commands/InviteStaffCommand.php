<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\InviteStaff;
use App\Enums\GymRole;
use App\Models\Gym;
use App\Support\CurrentGym;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

#[Signature('gym:invite {gym : Identificador del gimnasio} {email : Correo de la persona} {--role=admin : instructor, reception o admin}')]
#[Description('Invita por correo a alguien del personal; necesario para el primer administrador de un gimnasio')]
class InviteStaffCommand extends Command
{
    public function handle(CurrentGym $currentGym, InviteStaff $inviteStaff): int
    {
        $email = Str::lower(trim((string) $this->argument('email')));
        $gym = Gym::active()->where('slug', $this->argument('gym'))->first();
        $role = GymRole::tryFrom((string) $this->option('role'));

        if ($gym === null) {
            return $this->reject('No hay un gimnasio activo con ese identificador.');
        }

        if ($role === null || $role === GymRole::Member) {
            return $this->reject('El rol debe ser instructor, reception o admin.');
        }

        if (Validator::make(['email' => $email], ['email' => 'required|email|max:255'])->fails()) {
            return $this->reject('El correo no es válido.');
        }

        $currentGym->run($gym, fn () => $inviteStaff->handle($email, $role));

        $this->info("Invitación enviada a {$email} para {$gym->name}");

        return self::SUCCESS;
    }

    private function reject(string $message): int
    {
        $this->error($message);

        return self::FAILURE;
    }
}
