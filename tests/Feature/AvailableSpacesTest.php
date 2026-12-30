<?php

use App\Enums\BookingStatus;
use App\Enums\SpaceType;
use App\Models\Booking;
use App\Models\Space;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->travelTo('2027-03-01 12:00:00');
    useGym();
    actingInGym();
});

function availableUrl(string $start = '2027-03-01T14:00:00.000Z', string $end = '2027-03-01T15:00:00.000Z', array $extra = []): string
{
    return '/api/gyms/central/spaces/available?'.http_build_query(['startDateTime' => $start, 'endDateTime' => $end, ...$extra]);
}

it('excluye espacios ocupados e inactivos', function () {
    Space::factory()->create(['name' => 'Libre']);
    Space::factory()->inactive()->create();
    Booking::factory()->create(['starts_at' => '2027-03-01 14:30', 'ends_at' => '2027-03-01 15:30']);

    $response = $this->getJson(availableUrl())->assertOk();

    expect($response->json('*.name'))->toBe(['Libre']);
});

it('incluye espacios cuya reserva fue cancelada', function () {
    Booking::factory()->create([
        'starts_at' => '2027-03-01 14:00',
        'ends_at' => '2027-03-01 15:00',
        'status' => BookingStatus::Cancelled,
    ]);

    $this->getJson(availableUrl())->assertOk()->assertJsonCount(1);
});

it('convierte a UTC las fechas con otra zona horaria', function () {
    Booking::factory()->create(['starts_at' => '2027-03-01 14:00', 'ends_at' => '2027-03-01 15:00']);

    $this->getJson(availableUrl('2027-03-01T09:00:00-05:00', '2027-03-01T10:00:00-05:00'))
        ->assertOk()
        ->assertJsonCount(0);
});

it('filtra por tipo', function () {
    Space::factory()->create(['type' => SpaceType::GymArea]);
    Space::factory()->create(['type' => SpaceType::Locker]);

    $this->getJson(availableUrl(extra: ['type' => 6]))
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.type', 'Locker');
});

it('no hace más consultas cuando hay más espacios', function () {
    Space::factory()->count(5)->create();
    DB::enableQueryLog();

    $this->getJson(availableUrl())->assertOk()->assertJsonCount(5);

    // El gimnasio, la persona en él y los espacios.
    expect(DB::getQueryLog())->toHaveCount(6);
});

it('rechaza períodos imposibles', function (string $start, string $end, string $message) {
    $this->getJson(availableUrl($start, $end))->assertStatus(400)->assertExactJson(['message' => $message]);
})->with([
    'invertido' => ['2027-03-01T15:00:00Z', '2027-03-01T14:00:00Z', 'La fecha de inicio debe ser anterior a la fecha de fin'],
    'pasado' => ['2027-03-01T10:00:00Z', '2027-03-01T14:00:00Z', 'La fecha de inicio debe ser en el futuro'],
]);

it('rechaza parámetros inválidos', function () {
    $this->getJson('/api/gyms/central/spaces/available?startDateTime=ayer-no&type=99')
        ->assertStatus(400)
        ->assertExactJson(['errors' => [
            ['field' => 'StartDateTime', 'message' => 'La fecha de inicio no es válida'],
            ['field' => 'EndDateTime', 'message' => 'La fecha de fin no es válida'],
            ['field' => 'Type', 'message' => 'El tipo de espacio no es válido'],
        ]]);
});
