<?php

use App\Enums\BookingStatus;
use App\Enums\GymRole;
use App\Enums\SpaceType;
use App\Models\Booking;
use Illuminate\Support\Facades\Route;

// Evita que la documentación se desactualice sin que nadie lo note.
beforeEach(function () {
    useGym();
    actingInGym(GymRole::Admin);
    $this->spec = json_decode(file_get_contents(public_path('docs/openapi.json')), true, flags: JSON_THROW_ON_ERROR);
});

it('documenta exactamente los endpoints que existen', function () {
    $documented = collect($this->spec['paths'])->flatMap(fn ($operations, $path) => collect($operations)
        ->keys()
        ->intersect(['get', 'post', 'put', 'patch', 'delete'])
        ->map(fn ($method) => strtoupper($method).' '.$path));

    $existing = collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($route) => $route->uri() === 'health' || str_starts_with($route->uri(), 'api/'))
        ->map(fn ($route) => $route->methods()[0].' /'.$route->uri());

    expect($documented->sort()->values()->all())->toBe($existing->sort()->values()->all());
});

it('documenta los campos y valores que devuelve la API', function () {
    $booking = Booking::factory()->create();
    $schemas = $this->spec['components']['schemas'];

    expect(array_keys($this->getJson("/api/gyms/central/bookings/{$booking->id}")->json()))->toBe(array_keys($schemas['Booking']['properties']))
        ->and(array_keys($this->getJson("/api/gyms/central/spaces/{$booking->space_id}")->json()))->toBe(array_keys($schemas['Space']['properties']))
        ->and($schemas['Booking']['properties']['status']['enum'])->toBe(array_column(BookingStatus::cases(), 'value'))
        ->and($schemas['Space']['properties']['type']['enum'])->toBe(array_column(SpaceType::cases(), 'name'))
        ->and($schemas['SpaceTypeId']['enum'])->toBe(array_column(SpaceType::cases(), 'value'));
});
