<?php

use App\Models\User;
use App\Notifications\ResetPassword;
use App\Notifications\VerifyEmail;
use App\Support\EmailVerificationToken;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Laravel\Sanctum\Sanctum;

const INVALID_LINK = ['message' => 'El enlace no es válido o venció'];

it('confirma el correo con el enlace recibido, sin iniciar sesión', function () {
    $user = User::factory()->unverified()->create();

    $url = (new VerifyEmail)->toMail($user)->actionUrl;
    expect($url)->toStartWith('http://localhost:5173/verificar-correo/');

    $this->postJson('/api/auth/verify-email', ['token' => rawurldecode(basename(parse_url($url, PHP_URL_PATH)))])->assertNoContent();

    expect($user->refresh()->hasVerifiedEmail())->toBeTrue();
});

it('rechaza un enlace de confirmación que no sirve', function (Closure $token) {
    $user = User::factory()->unverified()->create();

    $this->postJson('/api/auth/verify-email', ['token' => $token($user)])->assertStatus(400)->assertExactJson(INVALID_LINK);

    expect($user->refresh()->hasVerifiedEmail())->toBeFalse();
})->with([
    'falso' => [fn () => 'inventado'],
    'vacío' => [fn () => null],
    'no es texto' => [fn () => ['a']],
    'de otro uso' => [fn () => Crypt::encryptString('{"user":"x"}')],
    'vencido' => [function (User $user) {
        $token = EmailVerificationToken::for($user);
        test()->travel(25)->hours();

        return $token;
    }],
    'de un correo anterior' => [function (User $user) {
        $token = EmailVerificationToken::for($user);
        $user->update(['email' => 'nuevo@correo.test']);

        return $token;
    }],
]);

it('reenvía la confirmación solo si hace falta', function () {
    Notification::fake();
    [$pending, $verified] = [User::factory()->unverified()->create(), User::factory()->create()];

    foreach ([$pending, $verified] as $user) {
        Sanctum::actingAs($user);
        $this->postJson('/api/auth/verify-email/resend')->assertNoContent();
    }

    Notification::assertSentTo($pending, VerifyEmail::class);
    Notification::assertNotSentTo($verified, VerifyEmail::class);
});

it('responde igual al recuperar una cuenta que existe y una que no', function () {
    Notification::fake();
    $user = User::factory()->create(['email' => 'ana@correo.test']);

    $this->postJson('/api/auth/forgot-password', ['email' => 'Ana@correo.test'])->assertNoContent();
    $this->postJson('/api/auth/forgot-password', ['email' => 'nadie@correo.test'])->assertNoContent();

    Notification::assertSentToTimes($user, ResetPassword::class, 1);
    Notification::assertCount(1);
});

it('cambia la contraseña una sola vez y cierra todas las sesiones', function () {
    $user = User::factory()->unverified()->create(['email' => 'ana@correo.test']);
    $user->createToken('web');
    $payload = ['email' => 'ana@correo.test', 'token' => Password::createToken($user), 'password' => 'clave-nueva'];

    $this->postJson('/api/auth/reset-password', $payload)->assertNoContent();

    $user->refresh();
    expect(Hash::check('clave-nueva', $user->password))->toBeTrue()
        ->and($user->tokens()->count())->toBe(0)
        ->and($user->hasVerifiedEmail())->toBeTrue();
    $this->postJson('/api/auth/reset-password', $payload)->assertStatus(400)->assertExactJson(INVALID_LINK);
});

it('no revela qué cuentas existen al cambiar la contraseña', function (string $email) {
    User::factory()->create(['email' => 'ana@correo.test']);

    $this->postJson('/api/auth/reset-password', ['email' => $email, 'token' => 'falso', 'password' => 'clave-nueva'])
        ->assertStatus(400)
        ->assertExactJson(INVALID_LINK);
})->with(['ana@correo.test', 'nadie@correo.test']);

it('escribe los correos en español y sin datos del usuario', function () {
    $user = User::factory()->create(['name' => '[Premio](http://malo.test)']);

    foreach ([new VerifyEmail, new ResetPassword('abc')] as $notification) {
        expect((string) $notification->toMail($user)->render())
            ->toContain('Saludos', 'copia y pega este enlace')
            ->not->toContain('malo.test', 'Regards', 'trouble');
    }
});
