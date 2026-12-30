<?php

use App\Models\Gym;
use App\Models\Invitation;
use App\Models\User;
use App\Notifications\StaffInvitation;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

it('invita al primer administrador de un gimnasio', function () {
    Notification::fake();
    $gym = Gym::factory()->create(['slug' => 'central']);

    $this->artisan('gym:invite', ['gym' => 'central', 'email' => 'Ana@Correo.test'])->assertSuccessful();

    Notification::assertSentOnDemandTimes(StaffInvitation::class, 1);
    $this->assertDatabaseHas('invitations', ['gym_id' => $gym->id, 'email' => 'ana@correo.test', 'role' => 'admin']);
});

it('rechaza una invitación inválida', function (array $arguments, string $message) {
    Gym::factory()->create(['slug' => 'central']);

    $this->artisan('gym:invite', [...['gym' => 'central', 'email' => 'ana@correo.test'], ...$arguments])
        ->expectsOutput($message)
        ->assertFailed();

    expect(Invitation::withoutGlobalScope('gym')->count())->toBe(0);
})->with([
    'gimnasio' => [['gym' => 'otro'], 'No hay un gimnasio activo con ese identificador.'],
    'correo' => [['email' => 'ana'], 'El correo no es válido.'],
    'rol' => [['--role' => 'member'], 'El rol debe ser instructor, reception o admin.'],
]);

it('crea la cuenta que administra la plataforma', function () {
    $this->artisan('platform:admin', ['email' => 'yo@correo.test'])
        ->expectsQuestion('Nombre', 'Yo')
        ->expectsQuestion('Contraseña', 'clave-muy-segura')
        ->assertSuccessful();

    $user = User::sole();
    expect($user->is_platform_admin)->toBeTrue()
        ->and($user->hasVerifiedEmail())->toBeTrue()
        ->and(Hash::check('clave-muy-segura', $user->password))->toBeTrue();
});

it('da el permiso a una cuenta existente solo si se confirma', function (string $answer, bool $granted) {
    $user = User::factory()->create(['name' => 'Ana', 'email' => 'ana@correo.test']);

    $this->artisan('platform:admin', ['email' => 'ana@correo.test'])
        ->expectsConfirmation('Ya existe la cuenta de Ana. ¿Darle el permiso?', $answer);

    expect($user->refresh()->is_platform_admin)->toBe($granted);
})->with([['yes', true], ['no', false]]);

it('administrar la plataforma no da acceso a los datos de un gimnasio', function () {
    useGym();
    $user = User::factory()->create();
    $user->forceFill(['is_platform_admin' => true])->save();

    $this->actingAs($user, 'sanctum')->getJson('/api/gyms/central/members')->assertNotFound();
});

it('nadie obtiene el permiso de plataforma al registrarse', function () {
    $this->postJson('/api/auth/register', [
        'name' => 'Ana', 'email' => 'ana@correo.test', 'password' => 'clave-segura', 'is_platform_admin' => true, 'isPlatformAdmin' => true,
    ])->assertCreated();

    expect(User::sole()->is_platform_admin)->toBeFalse();
});

it('no crea cuentas de ejemplo en producción', function () {
    $this->app->detectEnvironment(fn () => 'production');

    $this->artisan('db:seed', ['--force' => true])->assertSuccessful();

    expect(User::count())->toBe(0);
});
