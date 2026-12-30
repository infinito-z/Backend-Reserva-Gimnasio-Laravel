<?php

use App\Enums\GymRole;
use App\Models\GymMember;
use App\Models\Space;
use App\Models\User;
use Illuminate\Testing\TestResponse;

/** Repite una petición de Livewire como lo haría el navegador, a partir de la página recibida. */
function replayLivewire(TestResponse $page): TestResponse
{
    preg_match_all('/wire:snapshot="([^"]+)"/', (string) $page->getContent(), $snapshots);
    $snapshot = collect($snapshots[1])
        ->map(fn (string $value) => html_entity_decode($value, ENT_QUOTES))
        ->first(fn (string $value) => str_contains($value, 'ManageBookings'));
    preg_match('/data-update-uri="([^"]+)"/', (string) $page->getContent(), $uri);

    return test()->withHeaders(['X-Livewire' => 'true'])->postJson($uri[1], [
        'components' => [['snapshot' => $snapshot, 'updates' => (object) [], 'calls' => []]],
    ]);
}

it('sin sesión lleva a la página de acceso', function (string $url, string $login) {
    useGym();

    $this->get($url)->assertRedirect($login);
})->with([
    ['/panel/g/central/bookings', '/panel/login'],
    ['/plataforma/gimnasios', '/plataforma/login'],
]);

it('solo recepción y administración abren el panel de su gimnasio', function (GymRole $role, int $status) {
    useGym();

    $this->actingAs(joinGym($role)->user, 'web')->get('/panel/g/central/bookings')->assertStatus($status);
})->with([
    [GymRole::Member, 403], [GymRole::Instructor, 403], [GymRole::Reception, 200], [GymRole::Admin, 200],
]);

it('solo administración ve el registro de actividad', function (GymRole $role, int $status) {
    useGym();

    $this->actingAs(joinGym($role)->user, 'web')->get('/panel/g/central/registro')->assertStatus($status);
})->with([[GymRole::Reception, 403], [GymRole::Admin, 200]]);

it('no se abre el panel de otro gimnasio cambiando la dirección', function (string $page) {
    useGym('norte');
    useGym('central');
    $user = joinGym(GymRole::Admin)->user;

    $this->actingAs($user, 'web')->get("/panel/g/central/{$page}")->assertOk();
    $this->get("/panel/g/norte/{$page}")->assertNotFound();
})->with(['bookings', 'personas', 'espacios', 'membresias', 'planes', 'registro']);

it('ser socio de un gimnasio no abre su panel a quien administra otro', function () {
    $norte = useGym('norte');
    $user = joinGym()->user;
    useGym('central');
    GymMember::factory()->for($user)->role(GymRole::Admin)->create();

    $this->actingAs($user, 'web')->get('/panel/g/norte/bookings')->assertNotFound();
});

it('una persona o un gimnasio suspendidos no entran al panel', function (string $case) {
    $gym = useGym();
    joinGym(GymRole::Admin);
    $member = joinGym(GymRole::Admin);
    $case === 'persona' ? $member->update(['suspended_at' => now()]) : $gym->forceFill(['is_active' => false])->save();

    $this->actingAs($member->user, 'web')->get('/panel/g/central/bookings')->assertForbidden();
})->with(['persona', 'gimnasio']);

it('una página abierta sigue funcionando solo mientras se conserva el rol', function (GymRole $role, int $status) {
    useGym();
    $member = joinGym(GymRole::Reception);
    $page = $this->actingAs($member->user, 'web')->get('/panel/g/central/bookings')->assertOk();

    $member->update(['role' => $role]);

    replayLivewire($page)->assertStatus($status);
})->with([[GymRole::Reception, 200], [GymRole::Member, 403]]);

it('cada panel muestra solo datos de su gimnasio', function () {
    useGym('norte');
    Space::factory()->create(['name' => 'Sala del Norte']);
    useGym('central');
    Space::factory()->create(['name' => 'Sala del Centro']);

    $this->actingAs(joinGym(GymRole::Admin)->user, 'web')->get('/panel/g/central/espacios')
        ->assertOk()->assertSee('Sala del Centro')->assertDontSee('Sala del Norte');
});

it('las páginas del panel no cargan nada de otros sitios', function () {
    useGym();

    $html = (string) $this->actingAs(joinGym(GymRole::Admin)->user, 'web')->get('/panel/g/central/bookings')->assertOk()->getContent();

    preg_match_all('/(?:src|href)="https?:\/\/([^\/":]+)/', $html, $hosts);
    expect(array_unique($hosts[1]))->toBe(['localhost'])
        ->and($html)->toContain('data:image/svg+xml;base64,');
});

it('la plataforma es solo para quien la administra', function () {
    useGym();
    $this->actingAs(joinGym(GymRole::Admin)->user, 'web')->get('/plataforma/gimnasios')->assertForbidden();

    $owner = User::factory()->create()->forceFill(['is_platform_admin' => true]);
    $owner->save();
    $this->actingAs($owner, 'web')->get('/plataforma/gimnasios')->assertOk();
    // Administrar la plataforma no abre los datos de un gimnasio.
    $this->get('/panel/g/central/bookings')->assertForbidden();
});

it('la sesión del panel no sirve para la API', function () {
    useGym();

    $this->actingAs(joinGym(GymRole::Admin)->user, 'web')->getJson('/api/gyms/central/members')->assertUnauthorized();
});
