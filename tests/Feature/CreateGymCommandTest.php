<?php

use App\Models\Gym;

it('crea un gimnasio con un identificador según su nombre', function () {
    $this->artisan('gym:create', ['name' => 'Gimnasio Ñandú Sur'])
        ->expectsOutput('Gimnasio creado: Gimnasio Ñandú Sur (gimnasio-nandu-sur)')
        ->assertSuccessful();

    $this->getJson('/api/gyms/gimnasio-nandu-sur')->assertOk()->assertJson(['timezone' => 'America/Lima']);
});

it('rechaza datos inválidos', function (array $arguments, string $message) {
    Gym::factory()->create(['slug' => 'central']);

    $this->artisan('gym:create', $arguments)->expectsOutput($message)->assertFailed();

    expect(Gym::count())->toBe(1);
})->with([
    'identificador repetido' => [['name' => 'Central'], 'Ya existe un gimnasio con ese identificador; indica otro con --slug.'],
    'identificador inválido' => [['name' => 'X', '--slug' => 'Mi Gym'], 'El identificador solo admite minúsculas, números y guiones.'],
    'zona horaria inválida' => [['name' => 'X', '--timezone' => 'Lima'], 'La zona horaria no es válida.'],
]);
