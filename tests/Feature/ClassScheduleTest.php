<?php

use App\Actions\CancelBooking;
use App\Actions\CancelClassSession;
use App\Actions\ChangeScheduleInstructor;
use App\Actions\ChangeSessionInstructor;
use App\Actions\CreateBooking;
use App\Actions\CreateClassSchedule;
use App\Actions\DeactivateSpace;
use App\Actions\EndClassSchedule;
use App\Actions\UpdateSpace;
use App\Enums\ClassSessionStatus;
use App\Enums\GymRole;
use App\Enums\SpaceType;
use App\Exceptions\BusinessRuleException;
use App\Models\Activity;
use App\Models\Booking;
use App\Models\ClassSchedule;
use App\Models\ClassSession;
use App\Models\ClassType;
use App\Models\Space;
use App\Support\CurrentGym;
use Carbon\CarbonImmutable;

// Lunes 1 de marzo de 2027, 07:00 en Lima.
beforeEach(function () {
    $this->travelTo('2027-03-01 12:00:00');
    useGym();
    $this->space = Space::factory()->create(['capacity' => 10]);
    $this->type = ClassType::factory()->create(['name' => 'Yoga', 'duration_minutes' => 60]);
    $this->instructor = joinGym(GymRole::Instructor);
});

function scheduleClass(int $weekday = 1, string $startTime = '19:00', array $overrides = []): ClassSchedule
{
    return app(CreateClassSchedule::class)->handle(...[
        'classTypeId' => test()->type->id,
        'spaceId' => test()->space->id,
        'instructorId' => test()->instructor->user_id,
        'weekday' => $weekday,
        'startTime' => $startTime,
        'capacity' => 10,
        ...$overrides,
    ]);
}

/** Hora de Lima. */
function bookSpace(string $startsAt, int $minutes = 60): Booking
{
    $start = CarbonImmutable::parse($startsAt, 'America/Lima')->utc();

    return app(CreateBooking::class)->handle(test()->space->id, joinGym()->user_id, $start, $start->addMinutes($minutes));
}

it('crea las sesiones de las próximas 4 semanas, en la hora del gimnasio', function () {
    $schedule = scheduleClass();

    expect($schedule->sessions()->orderBy('starts_at')->get()->map(fn ($session) => $session->starts_at->toDateTimeString())->all())
        // 19:00 en Lima es 00:00 UTC del día siguiente.
        ->toBe(['2027-03-02 00:00:00', '2027-03-09 00:00:00', '2027-03-16 00:00:00', '2027-03-23 00:00:00', '2027-03-30 00:00:00']);
});

it('no crea la sesión de hoy si ya pasó la hora', function () {
    $schedule = scheduleClass(startTime: '06:00');

    expect($schedule->sessions()->min('local_date'))->toBe('2027-03-08');
});

it('conserva la hora local cuando cambia el horario de verano', function () {
    app(CurrentGym::class)->get()->update(['timezone' => 'America/New_York']);

    // Nueva York adelanta el reloj el 14 de marzo de 2027.
    expect(scheduleClass()->sessions()->orderBy('starts_at')->pluck('starts_at')->map->toTimeString()->all())
        ->toBe(['00:00:00', '00:00:00', '23:00:00', '23:00:00', '23:00:00']);
});

it('la generación agrega la semana que falta y se puede repetir', function () {
    $schedule = scheduleClass();
    app(CancelClassSession::class)->handle($schedule->sessions()->orderBy('starts_at')->first());

    $this->artisan('classes:generate')->expectsOutputToContain('Clases creadas: 0')->assertSuccessful();
    $this->travel(1)->weeks();
    $this->artisan('classes:generate')->expectsOutputToContain('Clases creadas: 1')->assertSuccessful();

    expect($schedule->sessions()->count())->toBe(6)
        ->and($schedule->sessions()->where('status', ClassSessionStatus::Cancelled)->count())->toBe(1);
});

it('genera en cada gimnasio activo, con sus propios datos', function () {
    $central = app(CurrentGym::class)->get();
    $schedules = collect(['norte' => true, 'cerrado' => false])->map(function (bool $isActive, string $slug) {
        $gym = useGym($slug);
        $gym->forceFill(['is_active' => $isActive])->save();

        return ClassSchedule::factory()->create();
    });
    app(CurrentGym::class)->set($central);

    $this->artisan('classes:generate')->assertSuccessful();

    $this->assertDatabaseCount('class_sessions', 5);
    expect(ClassSession::withoutGlobalScope('gym')->pluck('gym_id')->unique()->all())->toBe([$schedules['norte']->gym_id])
        ->and(app(CurrentGym::class)->id())->toBe($central->id);
});

it('la tarea está programada', function () {
    $this->artisan('schedule:list')->expectsOutputToContain('classes:generate');
});

it('rechaza un horario inválido', function (Closure $overrides, string $message) {
    expect(fn () => scheduleClass(overrides: $overrides->call($this)))->toThrow(BusinessRuleException::class, $message);

    expect(ClassSchedule::count())->toBe(0);
})->with([
    'más cupos que el espacio' => [fn () => ['capacity' => 11], 'Los cupos no pueden superar la capacidad del espacio (10)'],
    'espacio inactivo' => [fn () => ['spaceId' => Space::factory()->inactive()->create()->id], 'El espacio no está activo'],
    'tipo inactivo' => [fn () => ['classTypeId' => ClassType::factory()->create(['is_active' => false])->id], 'El tipo de clase no está activo'],
    'dictada por un socio' => [fn () => ['instructorId' => joinGym()->user_id], 'Quien dicta la clase debe ser parte del personal activo'],
    'instructor suspendido' => [function () {
        $this->instructor->update(['suspended_at' => now()]);

        return [];
    }, 'Quien dicta la clase debe ser parte del personal activo'],
]);

it('no admite dos clases en el mismo espacio a la misma hora', function (int $weekday, string $time, bool $collides) {
    scheduleClass(1, '19:00');
    $create = fn () => scheduleClass($weekday, $time);

    $collides
        ? expect($create)->toThrow(BusinessRuleException::class, 'El espacio ya tiene Yoga el lunes a las 19:00')
        : expect($create())->toBeInstanceOf(ClassSchedule::class);
})->with([
    'igual' => [1, '19:00', true], 'empieza durante' => [1, '19:59', true], 'termina durante' => [1, '18:01', true],
    'justo después' => [1, '20:00', false], 'justo antes' => [1, '18:00', false], 'otro día' => [2, '19:00', false],
]);

it('detecta el cruce del domingo de noche con el lunes', function () {
    scheduleClass(1, '00:30');

    expect(fn () => scheduleClass(7, '23:45'))->toThrow(BusinessRuleException::class);
    expect(scheduleClass(7, '23:30'))->toBeInstanceOf(ClassSchedule::class);
});

it('una clase no se programa sobre una reserva, aunque falten meses', function (string $bookedAt, int $minutes) {
    bookSpace($bookedAt, $minutes);

    expect(fn () => scheduleClass())->toThrow(BusinessRuleException::class, 'El espacio tiene una reserva que se cruza el');
    expect(ClassSchedule::count())->toBe(0);
})->with([['2027-03-01 19:30', 60], ['2027-03-08 17:00', 180], ['2027-08-02 19:00', 60]]);

it('una reserva cancelada o contigua no impide programar', function () {
    app(CancelBooking::class)->handle(bookSpace('2027-03-08 19:00'));
    bookSpace('2027-03-08 18:00');
    bookSpace('2027-03-08 20:00');

    expect(scheduleClass()->sessions()->count())->toBe(5);
});

it('no se reserva el espacio de una clase, aunque aún no se publique', function (string $startsAt) {
    scheduleClass();

    expect(fn () => bookSpace($startsAt))->toThrow(BusinessRuleException::class, 'El espacio no está disponible en el período solicitado');
    expect(bookSpace(str_replace('19:30', '20:00', $startsAt)))->toBeInstanceOf(Booking::class);
})->with(['2027-03-08 19:30', '2027-08-02 19:30']);

it('una clase que pasa la medianoche ocupa el día siguiente', function (string $startsAt) {
    scheduleClass(1, '23:30');

    expect(fn () => bookSpace($startsAt, 30))->toThrow(BusinessRuleException::class);
})->with(['2027-03-02 00:00', '2027-08-03 00:00']);

it('la disponibilidad descuenta las clases', function (string $startsAt, string $endsAt, int $free) {
    scheduleClass();
    actingInGym();

    $this->getJson("/api/gyms/central/spaces/available?startDateTime={$startsAt}&endDateTime={$endsAt}")->assertOk()->assertJsonCount($free);
})->with([
    ['2027-03-09T00:30:00Z', '2027-03-09T01:30:00Z', 0],
    ['2027-08-03T00:30:00Z', '2027-08-03T01:30:00Z', 0],
    ['2027-03-09T01:00:00Z', '2027-03-09T02:00:00Z', 1],
]);

it('cancelar una sesión libera el espacio solo esa fecha', function () {
    $schedule = scheduleClass();
    app(CancelClassSession::class)->handle($schedule->sessions()->where('local_date', '2027-03-08')->sole());

    expect(bookSpace('2027-03-08 19:00'))->toBeInstanceOf(Booking::class)
        ->and(fn () => bookSpace('2027-03-15 19:00'))->toThrow(BusinessRuleException::class)
        ->and($schedule->sessions()->upcoming()->count())->toBe(4);
});

it('no se cancela ni cambia una sesión que ya empezó', function () {
    $session = scheduleClass()->sessions()->orderBy('starts_at')->first();
    $this->travelTo($session->starts_at);

    expect(fn () => app(CancelClassSession::class)->handle($session))->toThrow(BusinessRuleException::class, 'La clase ya empezó o está cancelada')
        ->and(fn () => app(ChangeSessionInstructor::class)->handle($session, $this->instructor->user_id))->toThrow(BusinessRuleException::class);
});

it('un reemplazo vale para una fecha y sobrevive al cambio permanente', function () {
    [$substitute, $new] = [joinGym(GymRole::Instructor)->user_id, joinGym(GymRole::Admin)->user_id];
    $schedule = scheduleClass();
    app(ChangeSessionInstructor::class)->handle($schedule->sessions()->where('local_date', '2027-03-08')->sole(), $substitute);

    expect($schedule->sessions()->pluck('instructor_id')->countBy()->all())->toEqual([$substitute => 1, $this->instructor->user_id => 4]);

    app(ChangeScheduleInstructor::class)->handle($schedule, $new);

    expect($schedule->sessions()->pluck('instructor_id')->countBy()->all())->toEqual([$substitute => 1, $new => 4])
        ->and($schedule->refresh()->instructor_id)->toBe($new);
});

it('terminar un horario cancela lo que falta, conserva lo dictado y libera el espacio', function () {
    $schedule = scheduleClass();
    $this->travel(1)->weeks();

    app(EndClassSchedule::class)->handle($schedule);

    expect($schedule->sessions()->pluck('status', 'local_date')->map->value->all())->toEqual([
        '2027-03-01' => 'SCHEDULED', '2027-03-08' => 'CANCELLED', '2027-03-15' => 'CANCELLED', '2027-03-22' => 'CANCELLED', '2027-03-29' => 'CANCELLED',
    ])->and(scheduleClass())->toBeInstanceOf(ClassSchedule::class);
    $this->artisan('classes:generate')->expectsOutputToContain('Clases creadas: 0');
});

it('protege el espacio que usan las clases', function () {
    $schedule = scheduleClass(overrides: ['capacity' => 8]);
    $update = fn (int $capacity) => app(UpdateSpace::class)->handle($this->space, 'Sala', '', $capacity, SpaceType::GymArea);

    expect(fn () => $update(7))->toThrow(BusinessRuleException::class, 'El espacio tiene una clase con 8 cupos')
        ->and($update(8)->refresh()->capacity)->toBe(8)
        ->and(fn () => app(DeactivateSpace::class)->handle($this->space))->toThrow(BusinessRuleException::class);

    app(EndClassSchedule::class)->handle($schedule);
    app(DeactivateSpace::class)->handle($this->space);
    expect($this->space->refresh()->is_active)->toBeFalse();
});

it('registra lo que hacen las personas y no lo que genera el sistema', function () {
    $schedule = scheduleClass();
    expect(Activity::where('subject_type', 'ClassSession')->count())->toBe(0)
        ->and(Activity::where('subject_type', 'ClassSchedule')->sole()->subject_label)->toBe("Yoga · {$this->space->name} · Lunes 19:00");

    app(CancelClassSession::class)->handle($schedule->sessions()->orderBy('starts_at')->first());
    $activity = Activity::where('subject_type', 'ClassSession')->sole();

    expect($activity->summary())->toBe('Canceló')
        ->and($activity->subject_label)->toBe("Yoga · {$this->space->name} · 01/03/2027 19:00");
});
