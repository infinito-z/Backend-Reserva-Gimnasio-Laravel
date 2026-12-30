<?php

use App\Actions\CancelClassSession;
use App\Actions\EnrollInClass;
use App\Actions\GenerateClassSessions;
use App\Models\Booking;
use App\Models\ClassSchedule;
use App\Models\ClassSession;
use App\Models\ClassType;
use App\Models\Space;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->travelTo('2027-03-01 12:00:00');
    useGym();
});

function getWeek(string $from = '2027-03-01', string $to = '2027-03-07')
{
    return test()->getJson("/api/gyms/central/schedule?from={$from}&to={$to}");
}

it('devuelve la semana completa en una respuesta', function () {
    $me = actingInGym();
    $type = ClassType::factory()->create(['name' => 'Yoga', 'description' => 'Suave']);
    $schedule = ClassSchedule::factory()->for($type)->create(['capacity' => 1]);
    app(GenerateClassSessions::class)->handle($schedule);
    $session = $schedule->sessions()->orderBy('starts_at')->first();
    app(EnrollInClass::class)->handle($session, joinGym()->user_id);
    $enrollment = app(EnrollInClass::class)->handle($session, $me->user_id);
    $booking = Booking::factory()->create(['starts_at' => '2027-03-03 14:00', 'ends_at' => '2027-03-03 15:00']);

    getWeek()->assertOk()->assertExactJson([
        'sessions' => [[
            'id' => $session->id, 'name' => 'Yoga', 'description' => 'Suave', 'difficulty' => 'BEGINNER',
            'instructorName' => $schedule->instructor->name, 'spaceId' => $schedule->space_id, 'spaceName' => $schedule->space->name,
            'startDateTime' => '2027-03-02T00:00:00.000000Z', 'endDateTime' => '2027-03-02T01:00:00.000000Z',
            'capacity' => 1, 'confirmedCount' => 1, 'waitlistedCount' => 1, 'status' => 'SCHEDULED',
        ]],
        'enrollments' => [[
            'id' => $enrollment->id, 'sessionId' => $session->id, 'userId' => $me->user_id, 'status' => 'WAITLISTED', 'waitlistPosition' => 1,
        ]],
        'spaces' => Space::orderBy('name')->get()->map(fn (Space $space) => [
            'id' => $space->id, 'name' => $space->name, 'description' => $space->description, 'capacity' => $space->capacity, 'type' => 'GymArea', 'isActive' => true,
        ])->all(),
        // Sin datos de quién reservó.
        'occupied' => [
            ['spaceId' => $booking->space_id, 'startDateTime' => '2027-03-03T14:00:00.000000Z', 'endDateTime' => '2027-03-03T15:00:00.000000Z'],
            ['spaceId' => $schedule->space_id, 'startDateTime' => '2027-03-02T00:00:00.000000Z', 'endDateTime' => '2027-03-02T01:00:00.000000Z'],
        ],
    ]);
});

it('los días son los del gimnasio, no los de UTC', function (string $date, int $sessions) {
    actingInGym();
    // 22:00 del 2 de marzo en Lima.
    ClassSession::factory()->create(['starts_at' => now()->toImmutable()->setDateTime(2027, 3, 3, 3, 0)]);

    getWeek($date, $date)->assertOk()->assertJsonCount($sessions, 'sessions');
})->with([['2027-03-01', 0], ['2027-03-02', 1], ['2027-03-03', 0]]);

it('muestra una clase cancelada, pero no como espacio ocupado', function () {
    actingInGym();
    $session = ClassSession::factory()->create();
    app(CancelClassSession::class)->handle($session);

    getWeek()->assertJsonPath('sessions.0.status', 'CANCELLED')->assertJsonCount(0, 'occupied');
});

it('después de las 4 semanas marca ocupado el espacio de las clases que vendrán', function () {
    actingInGym();
    $schedule = ClassSchedule::factory()->create();

    getWeek('2027-08-02', '2027-08-08')->assertJsonCount(0, 'sessions')
        ->assertJsonPath('occupied', [['spaceId' => $schedule->space_id, 'startDateTime' => '2027-08-03T00:00:00.000000Z', 'endDateTime' => '2027-08-03T01:00:00.000000Z']]);
});

it('no hace más consultas cuando hay más clases', function () {
    actingInGym();
    $count = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        getWeek()->assertOk();

        return count(DB::getQueryLog());
    };
    ClassSession::factory()->create();
    $before = $count();
    ClassSession::factory()->count(5)->create();

    expect($count())->toBe($before);
});

it('rechaza un período inválido', function (string $from, string $to, string $message) {
    actingInGym();

    getWeek($from, $to)->assertStatus(400)->assertJsonPath('errors.0.message', $message);
})->with([
    ['', '2027-03-07', 'La fecha inicial debe tener el formato AAAA-MM-DD'],
    ['2027-03-01', '2027-02-30', 'La fecha final debe tener el formato AAAA-MM-DD'],
    ['2027-03-02', '2027-03-01', 'La fecha final no puede ser anterior a la inicial'],
    ['2027-03-01', '2027-04-01', 'El período no puede superar 31 días'],
]);
