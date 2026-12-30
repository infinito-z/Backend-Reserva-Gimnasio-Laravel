<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Actions\RegisterUser;
use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;

class SessionController extends Controller
{
    public function register(RegisterRequest $request, RegisterUser $registerUser): JsonResponse
    {
        $user = $registerUser->handle(
            name: $request->string('name')->toString(),
            email: $request->email(),
            password: $request->string('password')->toString(),
        );

        return $this->startSession($user, 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $password = $request->string('password')->toString();
        $user = User::where('email', $request->email())->first();

        if ($user === null) {
            // Tarda lo mismo que una comprobación real, para no revelar qué correos existen.
            Hash::make($password);
        }

        if ($user === null || ! Hash::check($password, $user->password)) {
            throw new BusinessRuleException('El correo o la contraseña no son correctos');
        }

        return $this->startSession($user);
    }

    public function show(#[CurrentUser] User $user): UserResource
    {
        return UserResource::make($user);
    }

    /** Cierra solo esta sesión; las de otros dispositivos siguen abiertas. */
    public function destroy(#[CurrentUser] User $user): Response
    {
        $user->tokens()->whereKey($user->currentAccessToken()->getKey())->delete();

        return response()->noContent();
    }

    private function startSession(User $user, int $status = 200): JsonResponse
    {
        return response()->json([
            'token' => $user->createToken('web')->plainTextToken,
            'user' => UserResource::make($user),
        ], $status);
    }
}
