<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\VerifyEmail;
use App\Support\EmailVerificationToken;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class EmailVerificationController extends Controller
{
    /** No exige sesión: el enlace puede abrirse en otro dispositivo. */
    public function verify(Request $request): Response
    {
        $token = $request->input('token');

        $user = (is_string($token) ? EmailVerificationToken::user($token) : null)
            ?? throw new BusinessRuleException('El enlace no es válido o venció');

        $user->markEmailAsVerified();

        return response()->noContent();
    }

    public function send(#[CurrentUser] User $user): Response
    {
        if (! $user->hasVerifiedEmail()) {
            $user->notify(new VerifyEmail);
        }

        return response()->noContent();
    }
}
