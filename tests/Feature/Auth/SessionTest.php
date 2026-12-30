<?php

use App\Enums\GymRole;
use App\Models\Gym;
use App\Models\GymMember;
use App\Models\User;
use App\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;

function registerPayload(array $overrides = []): array
{
    return [...['name' => 'Ana Ruiz', 'email' => 'Ana@Correo.test ', 'password' => 'clave-segura'], ...$overrides];
}

/** Petición con token real. Olvida al usuario anterior, como en una petición nueva. */
function withSession(string $token): object
{
    app('auth')->forgetGuards();

    return test()->withToken($token);
}

it('registra una cuenta, inicia sesión y envía el correo de confirmación', function () {
    Notification::fake();

    $response = $this->postJson('/api/auth/register', registerPayload())->assertCreated();
    $user = User::sole();

    $response->assertExactJson(['token' => $response->json('token'), 'user' => [
        'id' => $user->id,
        'name' => 'Ana Ruiz',
        'email' => 'ana@correo.test',
        'emailVerified' => false,
        'gyms' => [],
    ]]);
    expect($user->password)->not->toBe('clave-segura');
    Notification::assertSentTo($user, VerifyEmail::class);
    withSession($response->json('token'))->getJson('/api/auth/me')->assertOk()->assertExactJson($response->json('user'));
});

it('no permite asignarse permisos al registrarse', function () {
    $this->postJson('/api/auth/register', registerPayload(['email_verified_at' => '2020-01-01', 'emailVerified' => true]))->assertCreated();

    expect(User::sole()->email_verified_at)->toBeNull();
});

it('rechaza un registro inválido', function (array $data, string $field, string $message) {
    User::factory()->create(['email' => 'usado@correo.test']);

    $this->postJson('/api/auth/register', registerPayload($data))
        ->assertStatus(400)
        ->assertExactJson(['errors' => [['field' => $field, 'message' => $message]]]);

    expect(User::count())->toBe(1);
})->with([
    'sin nombre' => [['name' => ''], 'Name', 'El nombre es requerido'],
    'correo inválido' => [['email' => 'ana'], 'Email', 'El correo no es válido'],
    'correo repetido' => [['email' => 'USADO@correo.test'], 'Email', 'Ya existe una cuenta con ese correo'],
    'contraseña corta' => [['password' => '1234567'], 'Password', 'La contraseña debe tener al menos 8 caracteres'],
    'contraseña de más de 72 bytes' => [['password' => str_repeat('ñ', 37)], 'Password', 'La contraseña es demasiado larga'],
]);

it('inicia sesión y muestra los gimnasios activos con su rol', function () {
    $user = User::factory()->create(['email' => 'ana@correo.test']);
    foreach (['b' => GymRole::Admin, 'a' => GymRole::Member] as $slug => $role) {
        GymMember::factory()->for($user)->for(Gym::factory()->create(['name' => $slug, 'slug' => $slug]))->role($role)->create();
    }
    GymMember::factory()->for($user)->for(Gym::factory()->inactive()->create())->create();
    GymMember::factory()->for(Gym::factory()->create())->create();

    $this->postJson('/api/auth/login', ['email' => 'ANA@correo.test', 'password' => 'password'])
        ->assertOk()
        ->assertJsonPath('user.gyms', [
            ['slug' => 'a', 'name' => 'a', 'role' => 'member', 'suspended' => false],
            ['slug' => 'b', 'name' => 'b', 'role' => 'admin', 'suspended' => false],
        ]);
});

it('responde igual con un correo inexistente que con una contraseña incorrecta', function (string $email) {
    User::factory()->create(['email' => 'ana@correo.test']);

    $this->postJson('/api/auth/login', ['email' => $email, 'password' => 'incorrecta'])
        ->assertStatus(400)
        ->assertExactJson(['message' => 'El correo o la contraseña no son correctos']);
})->with(['ana@correo.test', 'nadie@correo.test']);

it('limita los intentos de inicio de sesión por correo', function () {
    User::factory()->create(['email' => 'ana@correo.test']);
    $attempt = fn (string $email) => $this->postJson('/api/auth/login', ['email' => $email, 'password' => 'incorrecta']);

    foreach (range(1, 5) as $i) {
        $attempt('ana@correo.test')->assertStatus(400);
    }

    $attempt('Ana@correo.test ')
        ->assertStatus(429)
        ->assertHeader('Retry-After')
        ->assertExactJson(['message' => 'Demasiados intentos. Espera un minuto y vuelve a probar']);
    $attempt('otra@correo.test')->assertStatus(400);

    $this->travel(61)->seconds();
    $attempt('ana@correo.test')->assertStatus(400);
});

it('limita los intentos por IP aunque cambie el correo', function () {
    foreach (range(1, 20) as $i) {
        $this->postJson('/api/auth/login', ['email' => "u{$i}@correo.test", 'password' => 'x'])->assertStatus(400);
    }

    $this->postJson('/api/auth/login', ['email' => 'u21@correo.test', 'password' => 'x'])->assertStatus(429);
});

it('no falla si el correo no es un texto', function () {
    $this->postJson('/api/auth/login', ['email' => ['a'], 'password' => 'x'])->assertStatus(400);
});

it('cierra solo la sesión actual', function () {
    $user = User::factory()->create();
    [$current, $other] = [$user->createToken('web')->plainTextToken, $user->createToken('web')->plainTextToken];

    withSession($current)->postJson('/api/auth/logout')->assertNoContent();

    withSession($current)->getJson('/api/auth/me')
        ->assertUnauthorized()
        ->assertExactJson(['message' => 'Inicia sesión para continuar']);
    withSession($other)->getJson('/api/auth/me')->assertOk();
});

it('responde 401 aunque no se pida JSON', function () {
    $this->get('/api/auth/me')
        ->assertUnauthorized()
        ->assertExactJson(['message' => 'Inicia sesión para continuar']);
});

it('la sesión vence a los 7 días', function () {
    $token = User::factory()->create()->createToken('web')->plainTextToken;

    $this->travel(6)->days();
    withSession($token)->getJson('/api/auth/me')->assertOk();

    $this->travel(25)->hours();
    withSession($token)->getJson('/api/auth/me')->assertUnauthorized();
});
