<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\User;
use App\Notifications\VerifyEmail;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

class RegisterUser
{
    public function handle(string $name, string $email, string $password): User
    {
        // El índice único decide, así dos peticiones simultáneas no crean duplicados.
        try {
            $user = User::create(compact('name', 'email', 'password'));
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'Ya existe una cuenta con ese correo']);
        }

        // Después de responder: un fallo del correo no debe impedir el registro, y se puede reenviar.
        defer(fn () => $user->notify(new VerifyEmail));

        return $user;
    }
}
