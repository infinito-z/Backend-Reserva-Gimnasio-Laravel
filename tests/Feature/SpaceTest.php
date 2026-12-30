<?php

use App\Enums\GymRole;
use App\Enums\SpaceType;
use App\Models\Space;

beforeEach(function () {
    useGym();
    actingInGym(GymRole::Admin);
});

function spacePayload(array $overrides = []): array
{
    return [...['name' => 'Sala A', 'description' => 'Con espejos', 'capacity' => 10, 'type' => 3], ...$overrides];
}

it('lista solo los espacios activos, ordenados por nombre', function () {
    Space::factory()->create(['name' => 'Zumba']);
    Space::factory()->create(['name' => 'Box']);
    Space::factory()->inactive()->create(['name' => 'Cerrada']);

    $response = $this->getJson('/api/gyms/central/spaces')->assertOk()->assertJsonCount(2);

    expect($response->json('*.name'))->toBe(['Box', 'Zumba']);
});

it('devuelve un espacio con el contrato del frontend', function () {
    $space = Space::factory()->create(['name' => 'Box', 'description' => 'Ring', 'type' => SpaceType::TrainingZone]);

    $this->getJson("/api/gyms/central/spaces/{$space->id}")->assertOk()->assertExactJson([
        'id' => $space->id,
        'name' => 'Box',
        'description' => 'Ring',
        'capacity' => 10,
        'type' => 'TrainingZone',
        'isActive' => true,
    ]);
});

it('crea un espacio', function () {
    $response = $this->postJson('/api/gyms/central/spaces', spacePayload())
        ->assertCreated()
        ->assertJson(['name' => 'Sala A', 'type' => 'GymArea', 'isActive' => true]);

    $response->assertHeader('Location', url('/api/gyms/central/spaces/'.$response->json('id')));
    $this->assertDatabaseHas('spaces', ['id' => $response->json('id'), 'type' => 3]);
});

it('acepta un espacio sin descripción', function () {
    $this->postJson('/api/gyms/central/spaces', spacePayload(['description' => '']))
        ->assertCreated()
        ->assertJson(['description' => '']);
});

it('rechaza datos inválidos', function (array $data, string $field, string $message) {
    $this->postJson('/api/gyms/central/spaces', spacePayload($data))
        ->assertStatus(400)
        ->assertExactJson(['errors' => [['field' => $field, 'message' => $message]]]);
})->with([
    'nombre vacío' => [['name' => ' '], 'Name', 'El nombre del espacio es requerido'],
    'nombre largo' => [['name' => str_repeat('a', 101)], 'Name', 'El nombre no puede exceder 100 caracteres'],
    'descripción larga' => [['description' => str_repeat('a', 501)], 'Description', 'La descripción no puede exceder 500 caracteres'],
    'capacidad cero' => [['capacity' => 0], 'Capacity', 'La capacidad debe ser mayor a cero'],
    'capacidad excesiva' => [['capacity' => 101], 'Capacity', 'La capacidad no puede exceder 100 personas'],
    'tipo inexistente' => [['type' => 99], 'Type', 'El tipo de espacio no es válido'],
    'tipo ausente' => [['type' => null], 'Type', 'El tipo de espacio no es válido'],
]);

it('rechaza un nombre repetido', function () {
    Space::factory()->create(['name' => 'Sala A']);

    $this->postJson('/api/gyms/central/spaces', spacePayload())
        ->assertStatus(400)
        ->assertExactJson(['message' => 'Ya existe un espacio con ese nombre']);
});

it('desactiva un espacio sin borrarlo', function () {
    $space = Space::factory()->create();

    $this->deleteJson("/api/gyms/central/spaces/{$space->id}")->assertNoContent();

    $this->getJson("/api/gyms/central/spaces/{$space->id}")->assertOk()->assertJson(['isActive' => false]);
});

it('responde 404 si el espacio no existe', function (string $method) {
    $this->json($method, '/api/gyms/central/spaces/'.fake()->uuid())
        ->assertNotFound()
        ->assertExactJson(['message' => 'Recurso no encontrado']);
})->with(['GET', 'DELETE']);
