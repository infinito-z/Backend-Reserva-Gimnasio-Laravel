<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

/**
 * Código del enlace que confirma un correo. Va cifrado y autenticado con la clave
 * de la aplicación, así que no hace falta guardarlo.
 */
class EmailVerificationToken
{
    private const PURPOSE = 'verify-email';

    private const HOURS = 24;

    public static function for(User $user): string
    {
        return Crypt::encryptString(json_encode([
            'purpose' => self::PURPOSE,
            'user' => $user->id,
            'email' => $user->email,
            'expires' => now()->addHours(self::HOURS)->getTimestamp(),
        ], JSON_THROW_ON_ERROR));
    }

    /** Devuelve null si el código es falso, venció o el correo cambió desde que se envió. */
    public static function user(string $token): ?User
    {
        try {
            $data = json_decode(Crypt::decryptString($token), true);
        } catch (DecryptException) {
            return null;
        }

        if (! is_array($data) || ($data['purpose'] ?? null) !== self::PURPOSE || $data['expires'] < now()->getTimestamp()) {
            return null;
        }

        $user = User::where('id', $data['user'])->first();

        return $user?->email === $data['email'] ? $user : null;
    }
}
