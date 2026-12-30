<?php

use App\Enums\GymRole;

/*
 * dotnet-responses.json contiene las respuestas reales de la API .NET, grabadas al ejecutar
 * estos pasos en orden sobre una base vacía. Aquí se repiten contra Laravel.
 * Las rutas cambiaron al separar gimnasios; el formato de las respuestas, no.
 * Cada diferencia aceptada está declarada en expectedResponse().
 */

const UNAVAILABLE = 'El espacio no está disponible en el período solicitado';

/** Reemplaza {space}, {booking}, etc. por los identificadores de esta ejecución, o al revés. */
function swap(mixed $value, array $map): mixed
{
    return json_decode(strtr(json_encode($value), $map), true);
}

function expectedResponse(string $name, mixed $response): mixed
{
    // La API .NET no asociaba la duración a ningún campo y, si el período
    // estaba invertido, agregaba además el error de duración mínima.
    if (isset($response['errors'])) {
        $response['errors'] = $name === 'crear reserva con período invertido'
            ? [$response['errors'][0]]
            : array_map(fn ($error) => [...$error, 'field' => $error['field'] ?: 'EndDateTime'], $response['errors']);
    }

    if (isset($response['message'])) {
        // El mensaje incluía el período en UTC, confuso para el usuario.
        if (str_starts_with($response['message'], UNAVAILABLE)) {
            $response['message'] = UNAVAILABLE;
        }

        if (str_contains($response['message'], ' no encontrad')) {
            $response['message'] = 'Recurso no encontrado';
        }
    }

    if (isset($response['status'])) {
        // El frontend compara los estados en mayúsculas.
        $response['status'] = strtoupper($response['status']);

        // La API .NET omitía la zona horaria al leer.
        foreach (['startDateTime', 'endDateTime'] as $key) {
            $response[$key] = rtrim($response[$key], 'Z').'.000000Z';
        }

        $response['createdAt'] = '<fecha>';
    }

    return is_array($response) && array_is_list($response)
        ? array_map(fn ($item) => expectedResponse($name, $item), $response)
        : $response;
}

function hideCreatedAt(mixed $response): mixed
{
    if (! is_array($response)) {
        return $response;
    }

    if (isset($response['createdAt'])) {
        expect($response['createdAt'])->toMatch('/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\d\.\d{6}Z$/');
        $response['createdAt'] = '<fecha>';
    }

    return array_is_list($response) ? array_map(hideCreatedAt(...), $response) : $response;
}

it('responde igual que la API .NET', function () {
    $steps = json_decode(file_get_contents(__DIR__.'/dotnet-responses.json'), true, flags: JSON_THROW_ON_ERROR);
    $ids = [];
    useGym();
    // La API .NET no tenía sesiones; se compara con lo que ve un administrador.
    actingInGym(GymRole::Admin, userId: '00000000-0000-0000-0000-000000000001');

    foreach ($steps as $step) {
        $path = strtr($step['path'], ['/api/Spaces' => '/api/gyms/central/spaces', '/api/Bookings' => '/api/gyms/central/bookings', ...$ids]);
        $response = $this->json($step['method'], $path, swap($step['body'] ?? [], $ids));

        if (isset($step['saveAs'])) {
            $ids['{'.$step['saveAs'].'}'] = $response->json('id');
        }

        $body = $response->getContent() === '' ? null : $response->json();

        expect($response->status())->toBe($step['status'], $step['name'])
            ->and(hideCreatedAt(swap($body, array_flip($ids))))
            ->toBe(expectedResponse($step['name'], $step['response']), $step['name']);
    }

    expect($steps)->toHaveCount(36);
});
