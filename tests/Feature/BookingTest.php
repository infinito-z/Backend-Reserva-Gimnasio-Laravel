<?php

use App\Enums\BookingStatus;
use App\Enums\GymRole;
use App\Models\Booking;
use App\Models\GymMember;
use App\Models\Space;
use App\Models\User;

const USER_ID = '00000000-0000-0000-0000-000000000001';

beforeEach(function () {
    $this->travelTo('2027-03-01 12:00:00');
    useGym();
    actingInGym(GymRole::Reception, USER_ID);
});

function bookingPayload(string $spaceId, array $overrides = []): array
{
    return [
        'spaceId' => $spaceId,
        'userId' => USER_ID,
        'startDateTime' => '2027-03-01T14:00:00.000Z',
        'endDateTime' => '2027-03-01T15:00:00.000Z',
        'notes' => 'Llevo toalla',
        ...$overrides,
    ];
}

it('crea una reserva confirmada con el contrato del frontend', function () {
    $space = Space::factory()->create(['name' => 'Box']);

    $response = $this->postJson('/api/gyms/central/bookings', bookingPayload($space->id))->assertCreated();

    $id = $response->json('id');
    $response->assertHeader('Location', url("/api/gyms/central/bookings/{$id}"))->assertExactJson([
        'id' => $id,
        'spaceId' => $space->id,
        'spaceName' => 'Box',
        'userId' => USER_ID,
        'startDateTime' => '2027-03-01T14:00:00.000000Z',
        'endDateTime' => '2027-03-01T15:00:00.000000Z',
        'status' => 'CONFIRMED',
        'notes' => 'Llevo toalla',
        'createdAt' => '2027-03-01T12:00:00.000000Z',
    ]);

    // Al leerla, las fechas conservan la zona horaria.
    expect($this->getJson("/api/gyms/central/bookings/{$id}")->assertOk()->json())->toBe($response->json());
});

it('guarda en UTC las fechas con otra zona horaria', function () {
    $this->postJson('/api/gyms/central/bookings', bookingPayload(Space::factory()->create()->id, [
        'startDateTime' => '2027-03-01T09:00:00-05:00',
        'endDateTime' => '2027-03-01T10:00:00-05:00',
    ]))->assertCreated();

    $this->assertDatabaseHas('bookings', ['starts_at' => '2027-03-01 14:00:00', 'ends_at' => '2027-03-01 15:00:00']);
});

it('rechaza datos inválidos', function (array $data, string $field, string $message) {
    $this->postJson('/api/gyms/central/bookings', bookingPayload(Space::factory()->create()->id, $data))
        ->assertStatus(400)
        ->assertExactJson(['errors' => [['field' => $field, 'message' => $message]]]);

    $this->assertDatabaseEmpty('bookings');
})->with([
    'sin espacio' => [['spaceId' => null], 'SpaceId', 'El ID del espacio es requerido'],
    'usuario inválido' => [['userId' => 'x'], 'UserId', 'El ID del usuario no es válido'],
    'inicio pasado' => [['startDateTime' => '2027-03-01T11:00:00Z'], 'StartDateTime', 'La fecha de inicio debe ser en el futuro'],
    'fin antes del inicio' => [['endDateTime' => '2027-03-01T13:00:00Z'], 'EndDateTime', 'La fecha de fin debe ser posterior a la fecha de inicio'],
    'menos de 30 minutos' => [['endDateTime' => '2027-03-01T14:29:00Z'], 'EndDateTime', 'La duración mínima de una reserva es de 30 minutos'],
    'más de 8 horas' => [['endDateTime' => '2027-03-01T22:01:00Z'], 'EndDateTime', 'La duración máxima de una reserva es de 8 horas'],
    'notas largas' => [['notes' => str_repeat('a', 501)], 'Notes', 'Las notas no pueden exceder 500 caracteres'],
]);

it('acepta las duraciones límite', function (string $end) {
    $this->postJson('/api/gyms/central/bookings', bookingPayload(Space::factory()->create()->id, ['endDateTime' => $end]))
        ->assertCreated();
})->with(['30 minutos' => '2027-03-01T14:30:00Z', '8 horas' => '2027-03-01T22:00:00Z']);

it('rechaza un horario que se cruza con otra reserva', function () {
    $booking = Booking::factory()->create(['starts_at' => '2027-03-01 14:30', 'ends_at' => '2027-03-01 15:30']);

    $this->postJson('/api/gyms/central/bookings', bookingPayload($booking->space_id))
        ->assertStatus(400)
        ->assertExactJson(['message' => 'El espacio no está disponible en el período solicitado']);
});

it('permite reservar un horario cancelado o el siguiente a otra reserva', function (array $existing) {
    $booking = Booking::factory()->create($existing);

    $this->postJson('/api/gyms/central/bookings', bookingPayload($booking->space_id))->assertCreated();
})->with([
    'cancelada' => [['starts_at' => '2027-03-01 14:00', 'ends_at' => '2027-03-01 15:00', 'status' => BookingStatus::Cancelled]],
    'contigua' => [['starts_at' => '2027-03-01 13:00', 'ends_at' => '2027-03-01 14:00']],
]);

it('rechaza a quien no pertenece al gimnasio o está suspendido', function (Closure $userId) {
    $this->postJson('/api/gyms/central/bookings', bookingPayload(Space::factory()->create()->id, ['userId' => $userId()]))
        ->assertStatus(400)
        ->assertExactJson(['message' => 'La persona no pertenece a este gimnasio o está suspendida']);
})->with([
    'ajeno' => [fn () => User::factory()->create()->id],
    'suspendido' => [fn () => GymMember::factory()->suspended()->create()->user_id],
]);

it('rechaza espacios inactivos o inexistentes', function (Closure $spaceId) {
    $this->postJson('/api/gyms/central/bookings', bookingPayload($spaceId()))
        ->assertStatus(400)
        ->assertExactJson(['message' => 'El espacio no está disponible en el período solicitado']);
})->with([
    'inactivo' => [fn () => Space::factory()->inactive()->create()->id],
    'inexistente' => [fn () => fake()->uuid()],
]);

it('reserva para quien inició sesión si no se indica otra persona', function () {
    $this->postJson('/api/gyms/central/bookings', bookingPayload(Space::factory()->create()->id, ['userId' => null]))
        ->assertCreated()
        ->assertJson(['userId' => USER_ID]);
});

it('lista solo las reservas del usuario, de la más reciente a la más antigua', function () {
    Booking::factory()->create();
    $first = Booking::factory()->create(['user_id' => USER_ID, 'starts_at' => '2027-03-02 14:00', 'ends_at' => '2027-03-02 15:00']);
    $last = Booking::factory()->create(['user_id' => USER_ID, 'starts_at' => '2027-03-03 14:00', 'ends_at' => '2027-03-03 15:00']);

    $response = $this->getJson('/api/gyms/central/bookings/mine')->assertOk();
    $this->getJson('/api/gyms/central/bookings/user/'.USER_ID)->assertOk()->assertExactJson($response->json());

    expect($response->json('*.id'))->toBe([$last->id, $first->id])
        ->and($response->json('0.spaceName'))->toBe($last->space->name);
});

it('responde 404 si la reserva no existe', function () {
    $this->getJson('/api/gyms/central/bookings/'.fake()->uuid())
        ->assertNotFound()
        ->assertExactJson(['message' => 'Recurso no encontrado']);
});

it('cancela una reserva y libera el horario', function () {
    $booking = Booking::factory()->create(['starts_at' => '2027-03-01 14:00', 'ends_at' => '2027-03-01 15:00']);

    $this->deleteJson("/api/gyms/central/bookings/{$booking->id}")->assertNoContent();

    $this->getJson("/api/gyms/central/bookings/{$booking->id}")->assertOk()->assertJson(['status' => 'CANCELLED']);
    $this->postJson('/api/gyms/central/bookings', bookingPayload($booking->space_id))->assertCreated();
});

it('no cancela una reserva completada o ya cancelada', function (BookingStatus $status) {
    $booking = Booking::factory()->create(['status' => $status]);

    $this->deleteJson("/api/gyms/central/bookings/{$booking->id}")
        ->assertStatus(400)
        ->assertExactJson(['message' => 'No se puede cancelar una reserva completada o ya cancelada']);

    expect($booking->refresh()->status)->toBe($status);
})->with([BookingStatus::Completed, BookingStatus::Cancelled]);
