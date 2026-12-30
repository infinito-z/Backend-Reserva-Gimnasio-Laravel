<?php

use App\Enums\GymRole;
use App\Models\GymMember;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

const LAST_ADMIN = ['message' => 'El gimnasio debe tener al menos un administrador'];

beforeEach(fn () => useGym());

it('permite unirse como socio con el correo confirmado', function () {
    Sanctum::actingAs($user = User::factory()->create());

    $this->postJson('/api/gyms/central/join', ['role' => 'admin'])->assertCreated()->assertJson(['slug' => 'central', 'role' => 'member', 'suspended' => false]);
    $this->postJson('/api/gyms/central/join')->assertOk();

    expect($user->memberships()->count())->toBe(1);
});

it('no permite unirse sin confirmar el correo', function () {
    Sanctum::actingAs(User::factory()->unverified()->create());

    $this->postJson('/api/gyms/central/join')
        ->assertStatus(400)
        ->assertExactJson(['message' => 'Confirma tu correo antes de unirte a un gimnasio']);
    $this->assertDatabaseEmpty('gym_members');
});

it('unirse de nuevo no levanta una suspensión ni cambia el rol', function () {
    $member = GymMember::factory()->role(GymRole::Instructor)->suspended()->create();
    Sanctum::actingAs($member->user);

    $this->postJson('/api/gyms/central/join')->assertOk()->assertJson(['role' => 'instructor', 'suspended' => true]);
});

it('lista a las personas con su rol', function () {
    $admin = actingInGym(GymRole::Admin);

    $this->getJson('/api/gyms/central/members')->assertOk()->assertJsonCount(1)->assertJson([[
        'id' => $admin->id,
        'userId' => $admin->user_id,
        'email' => $admin->user->email,
        'role' => 'admin',
        'suspended' => false,
    ]]);
});

it('suspende, reactiva y cambia el rol de una persona', function () {
    actingInGym(GymRole::Admin);
    $member = joinGym();

    $this->putJson("/api/gyms/central/members/{$member->id}/suspension")->assertOk()->assertJson(['suspended' => true]);
    $this->deleteJson("/api/gyms/central/members/{$member->id}/suspension")->assertOk()->assertJson(['suspended' => false]);
    $this->putJson("/api/gyms/central/members/{$member->id}/role", ['role' => 'reception'])->assertOk()->assertJson(['role' => 'reception']);
    $this->putJson("/api/gyms/central/members/{$member->id}/role", ['role' => 'dueño'])->assertStatus(400);

    expect($member->refresh()->role)->toBe(GymRole::Reception);
});

it('no deja al gimnasio sin administrador', function () {
    $admin = actingInGym(GymRole::Admin);
    // No cuentan: uno está suspendido y el otro es de otro gimnasio.
    GymMember::factory()->role(GymRole::Admin)->suspended()->create();
    useGym('norte');
    joinGym(GymRole::Admin);

    $this->putJson("/api/gyms/central/members/{$admin->id}/suspension")->assertStatus(400)->assertExactJson(LAST_ADMIN);
    $this->putJson("/api/gyms/central/members/{$admin->id}/role", ['role' => 'member'])->assertStatus(400)->assertExactJson(LAST_ADMIN);
    $this->putJson("/api/gyms/central/members/{$admin->id}/role", ['role' => 'admin'])->assertOk();
});

it('un administrador puede dejar el cargo si queda otro', function () {
    $admin = actingInGym(GymRole::Admin);
    joinGym(GymRole::Admin);

    $this->putJson("/api/gyms/central/members/{$admin->id}/role", ['role' => 'member'])->assertOk();
    $this->getJson('/api/gyms/central/members')->assertForbidden();
});
