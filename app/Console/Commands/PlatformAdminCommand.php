<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

#[Signature('platform:admin {email : Correo de la cuenta}')]
#[Description('Da el permiso de administrar la plataforma; crea la cuenta si no existe')]
class PlatformAdminCommand extends Command
{
    public function handle(): int
    {
        $email = Str::lower(trim((string) $this->argument('email')));
        $user = User::where('email', $email)->first();

        if ($user !== null) {
            if (! $this->confirm("Ya existe la cuenta de {$user->name}. ¿Darle el permiso?")) {
                return self::FAILURE;
            }
        } else {
            $validator = Validator::make([
                'email' => $email,
                'name' => $this->ask('Nombre'),
                // No se pide como argumento: quedaría en el historial de la terminal.
                'password' => $this->secret('Contraseña'),
            ], [
                'email' => ['required', 'email', 'max:255'],
                'name' => ['required', 'string', 'max:100'],
                'password' => ['required', 'string', 'min:12', 'regex:/^.{0,72}$/sD'],
            ], [
                'email.*' => 'El correo no es válido.',
                'name.*' => 'El nombre es requerido y no puede exceder 100 caracteres.',
                'password.*' => 'La contraseña debe tener entre 12 y 72 caracteres.',
            ]);

            if ($validator->fails()) {
                foreach ($validator->errors()->all() as $message) {
                    $this->error($message);
                }

                return self::FAILURE;
            }

            $user = new User($validator->validated());
            $user->forceFill(['email_verified_at' => now()]);
        }

        // Fuera de los campos asignables: ninguna petición puede cambiarlo.
        $user->is_platform_admin = true;
        $user->save();

        $this->info("{$user->email} administra la plataforma");

        return self::SUCCESS;
    }
}
