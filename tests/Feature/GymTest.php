<?php

use App\Models\Gym;
use App\Support\CurrentGym;

it('muestra los datos públicos de un gimnasio', function () {
    Gym::factory()->create(['name' => 'Gimnasio Central', 'slug' => 'central']);

    $this->getJson('/api/gyms/central')->assertOk()->assertExactJson([
        'slug' => 'central',
        'name' => 'Gimnasio Central',
        'timezone' => 'America/Lima',
    ]);
});

it('responde 404 si el gimnasio no existe o está inactivo', function () {
    Gym::factory()->inactive()->create(['slug' => 'cerrado']);

    $this->getJson('/api/gyms/no-existe')->assertNotFound()->assertExactJson(['message' => 'Recurso no encontrado']);
    $this->getJson('/api/gyms/cerrado')->assertNotFound()->assertExactJson(['message' => 'Recurso no encontrado']);
});

it('falla si se pide el gimnasio actual sin haberlo definido', function () {
    (new CurrentGym)->id();
})->throws(LogicException::class);

it('restaura el gimnasio anterior aunque la operación falle', function () {
    [$first, $second] = Gym::factory()->count(2)->create();
    $current = new CurrentGym;
    $current->set($first);

    expect(fn () => $current->run($second, fn () => throw new RuntimeException($current->id())))
        ->toThrow(RuntimeException::class, $second->id)
        ->and($current->id())->toBe($first->id);
});
