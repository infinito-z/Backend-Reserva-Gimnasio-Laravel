<?php

use App\Exceptions\BusinessRuleException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

it('devuelve los errores de validación con el formato que espera el frontend', function () {
    Route::post('/api/_test', fn (Request $request) => $request->validate(
        ['name' => 'required', 'startDateTime' => 'required'],
        ['name.required' => 'Falta el nombre', 'startDateTime.required' => 'Falta el inicio'],
    ));

    $this->postJson('/api/_test')
        ->assertStatus(400)
        ->assertExactJson(['errors' => [
            ['field' => 'Name', 'message' => 'Falta el nombre'],
            ['field' => 'StartDateTime', 'message' => 'Falta el inicio'],
        ]]);
});

it('devuelve las reglas de negocio incumplidas como 400 con mensaje', function () {
    Route::get('/api/_test', fn () => throw new BusinessRuleException('El espacio no está disponible'));

    $this->getJson('/api/_test')
        ->assertStatus(400)
        ->assertExactJson(['message' => 'El espacio no está disponible']);
});

it('responde JSON en rutas inexistentes aunque no se pida', function () {
    $this->get('/no-existe')->assertNotFound()->assertHeader('Content-Type', 'application/json');
});
