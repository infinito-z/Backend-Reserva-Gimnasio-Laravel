<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Models\User;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Password;

class PasswordController extends Controller
{
    /** Responde igual, y en el mismo tiempo, exista o no la cuenta: el correo se envía después. */
    public function forgot(ForgotPasswordRequest $request): Response
    {
        $credentials = ['email' => $request->email()];

        defer(fn () => Password::sendResetLink($credentials));

        return response()->noContent();
    }

    public function reset(ResetPasswordRequest $request): Response
    {
        $status = Password::reset($request->safe(['email', 'token', 'password']), function (User $user, string $password): void {
            $user->password = $password;
            $user->save();
            // Quien abrió el enlace demostró que el correo es suyo.
            $user->markEmailAsVerified();
            // Si alguien más había entrado, pierde el acceso.
            $user->tokens()->delete();
        });

        if ($status !== Password::PasswordReset) {
            throw new BusinessRuleException('El enlace no es válido o venció');
        }

        return response()->noContent();
    }
}
