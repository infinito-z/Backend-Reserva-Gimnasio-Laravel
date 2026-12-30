<?php

use App\Actions\InviteStaff;
use App\Enums\GymRole;
use App\Models\GymMember;
use App\Models\Invitation;
use App\Models\User;
use App\Notifications\StaffInvitation;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;

const INVALID_INVITATION = ['message' => 'La invitación no es válida, ya se usó o venció'];

beforeEach(function () {
    Notification::fake();
    $this->gym = useGym();
});

/** Invita y devuelve el código que llegó en el último correo. */
function invite(string $email = 'ana@correo.test', GymRole $role = GymRole::Instructor): string
{
    app(InviteStaff::class)->handle($email, $role);

    $sent = Notification::sent(new AnonymousNotifiable, StaffInvitation::class, fn ($n, $channels, $notifiable) => $notifiable->routes['mail'] === $email);

    return basename($sent->last()->toMail()->actionUrl);
}

it('invita por correo sin exponer el código', function () {
    actingInGym(GymRole::Admin);

    $response = $this->postJson('/api/gyms/central/invitations', ['email' => 'Ana@Correo.test', 'role' => 'reception'])
        ->assertCreated()
        ->assertJson(['email' => 'ana@correo.test', 'role' => 'reception', 'gym' => ['slug' => 'central']]);

    expect(array_keys($response->json()))->toBe(['gym', 'email', 'role', 'expiresAt']);
    Notification::assertSentOnDemandTimes(StaffInvitation::class, 1);
});

it('rechaza invitaciones inválidas', function (array $data, string $field) {
    actingInGym(GymRole::Admin);

    $this->postJson('/api/gyms/central/invitations', [...['email' => 'ana@correo.test', 'role' => 'admin'], ...$data])
        ->assertStatus(400)
        ->assertJsonPath('errors.0.field', $field);
    Notification::assertNothingSent();
})->with([
    'correo' => [['email' => 'ana'], 'Email'],
    'rol de socio' => [['role' => 'member'], 'Role'],
    'rol inexistente' => [['role' => 'dueño'], 'Role'],
]);

it('se acepta una sola vez y confirma el correo', function () {
    $token = invite();
    Sanctum::actingAs($user = User::factory()->unverified()->create(['email' => 'ana@correo.test']));

    $this->getJson("/api/invitations/{$token}")->assertOk()->assertJson(['gym' => ['name' => $this->gym->name], 'role' => 'instructor']);
    $this->postJson("/api/invitations/{$token}/accept")->assertSuccessful()->assertJson(['slug' => 'central', 'role' => 'instructor']);

    expect($user->refresh()->hasVerifiedEmail())->toBeTrue();
    $this->getJson("/api/invitations/{$token}")->assertNotFound();
    $this->postJson("/api/invitations/{$token}/accept")->assertStatus(400)->assertExactJson(INVALID_INVITATION);
});

it('no la acepta una cuenta con otro correo', function () {
    $token = invite();
    Sanctum::actingAs(User::factory()->create());

    $this->postJson("/api/invitations/{$token}/accept")->assertStatus(400)->assertExactJson(['message' => 'Esta invitación es para otro correo']);

    $this->assertDatabaseEmpty('gym_members');
});

it('deja de servir si vence, se reemplaza o el gimnasio se desactiva', function (Closure $change) {
    $token = invite();
    Sanctum::actingAs(User::factory()->create(['email' => 'ana@correo.test']));
    $change->call($this);

    $this->getJson("/api/invitations/{$token}")->assertNotFound();
    $this->postJson("/api/invitations/{$token}/accept")->assertStatus(400)->assertExactJson(INVALID_INVITATION);
})->with([
    'vencida' => [fn () => $this->travel(8)->days()],
    'reemplazada' => [fn () => invite(role: GymRole::Admin)],
    'gimnasio inactivo' => [fn () => $this->gym->forceFill(['is_active' => false])->save()],
]);

it('invitar en un gimnasio no anula la invitación de otro', function () {
    $token = invite();
    useGym('norte');
    invite();

    $this->getJson("/api/invitations/{$token}")->assertOk()->assertJsonPath('gym.slug', 'central');
});

it('cambia el rol de un socio que ya pertenecía', function () {
    $member = joinGym();
    $token = invite($member->user->email, GymRole::Reception);
    Sanctum::actingAs($member->user);

    $this->postJson("/api/invitations/{$token}/accept")->assertOk()->assertJson(['role' => 'reception']);
    expect(GymMember::count())->toBe(1);
});

it('no levanta una suspensión ni quita al último administrador', function (Closure $member, string $message) {
    $member = $member();
    $token = invite($member->user->email);
    Sanctum::actingAs($member->user);

    $this->postJson("/api/invitations/{$token}/accept")->assertStatus(400)->assertExactJson(['message' => $message]);
    expect(Invitation::pending()->count())->toBe(1);
})->with([
    'suspendido' => [fn () => GymMember::factory()->suspended()->create(), 'Tu acceso a este gimnasio está suspendido'],
    'último administrador' => [fn () => joinGym(GymRole::Admin), 'El gimnasio debe tener al menos un administrador'],
]);
