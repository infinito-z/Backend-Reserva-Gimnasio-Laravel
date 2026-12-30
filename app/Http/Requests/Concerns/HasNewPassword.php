<?php

declare(strict_types=1);

namespace App\Http\Requests\Concerns;

trait HasNewPassword
{
    /** @return array<string, list<string>> */
    protected function passwordRules(): array
    {
        // bcrypt ignora lo que pase de 72 bytes. Sin el modificador "u", el punto cuenta bytes.
        return ['password' => ['bail', 'required', 'string', 'min:8', 'regex:/^.{0,72}$/sD']];
    }

    /** @return array<string, string> */
    protected function passwordMessages(): array
    {
        return [
            'password.required' => 'La contraseña es requerida',
            'password.string' => 'La contraseña debe ser un texto',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres',
            'password.*' => 'La contraseña es demasiado larga',
        ];
    }
}
