<?php

use App\Actions\CancelEnrollment;
use App\Actions\CancelMembership;
use App\Actions\CreateBooking;
use App\Actions\EnrollInClass;
use App\Actions\FreezeMembership;
use App\Actions\RegisterMembership;
use App\Actions\ResumeMembership;
use App\Enums\DurationUnit;
use App\Enums\EnrollmentStatus;
use App\Enums\GymRole;
use App\Enums\MembershipStatus;
use App\Enums\PaymentMethod;
use App\Exceptions\BusinessRuleException;
use App\Models\Activity;
use App\Models\Booking;
use App\Models\ClassSession;
use App\Models\Enrollment;
use App\Models\GymMember;
use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Models\Payment;
use App\Models\Space;
use Carbon\CarbonImmutable;
use Laravel\Sanctum\Sanctum;

// Lunes 1 de marzo de 2027, 07:00 en Lima.
beforeEach(function () {
    $this->travelTo('2027-03-01 12:00:00');
    useGym();
    $this->plan = MembershipPlan::factory()->create(['name' => 'Mensual', 'price_cents' => 9990]);
    // Sin la membresía que agrega joinGym().
    $this->member = GymMember::factory()->create();
});

function pay(?string $startsOn = null, ?MembershipPlan $plan = null): Membership
{
    return app(RegisterMembership::class)->handle(test()->member->user_id, ($plan ?? test()->plan)->id, PaymentMethod::Cash, startsOn: $startsOn);
}

/** Una clase a las 18:00 de Lima de ese día. */
function classOn(string $date, int $capacity = 10): ClassSession
{
    return ClassSession::factory()->create(['starts_at' => CarbonImmutable::parse("{$date} 18:00", 'America/Lima')->utc(), 'local_date' => $date, 'capacity' => $capacity]);
}

function enrollOn(string $date): Enrollment
{
    return app(EnrollInClass::class)->handle(classOn($date), test()->member->user_id);
}

function bookOn(string $date): Booking
{
    $startsAt = CarbonImmutable::parse("{$date} 10:00", 'America/Lima')->utc();

    return app(CreateBooking::class)->handle(Space::factory()->create()->id, test()->member->user_id, $startsAt, $startsAt->addHour());
}

function period(Membership $membership): array
{
    $membership->refresh();

    return [$membership->starts_on, $membership->ends_on];
}

it('un socio vencido no puede reservar y, tras registrar su pago, sí', function () {
    Membership::factory()->create(['user_id' => $this->member->user_id, 'ends_on' => '2027-02-28']);
    Sanctum::actingAs($this->member->user);
    $session = classOn('2027-03-02');
    $enroll = fn () => $this->postJson("/api/gyms/central/sessions/{$session->id}/enrollments");
    $book = fn () => $this->postJson('/api/gyms/central/bookings', [
        'spaceId' => Space::factory()->create()->id, 'startDateTime' => '2027-03-03T15:00:00Z', 'endDateTime' => '2027-03-03T16:00:00Z',
    ]);

    $enroll()->assertStatus(400)->assertExactJson(['message' => 'No hay una membresía vigente para el 02/03/2027']);
    $book()->assertStatus(400)->assertExactJson(['message' => 'No hay una membresía vigente para el 03/03/2027']);

    pay();

    $enroll()->assertCreated();
    $book()->assertCreated();
});

it('lo que cuenta es la fecha de la clase, no la de hoy', function () {
    pay();

    expect(enrollOn('2027-03-31')->status)->toBe(EnrollmentStatus::Confirmed)
        ->and(fn () => enrollOn('2027-04-01'))->toThrow(BusinessRuleException::class, 'No hay una membresía vigente para el 01/04/2027');
});

it('usa la fecha del gimnasio y no la de UTC', function () {
    pay();
    // 31 de marzo a las 20:00 en Lima; en UTC ya es 1 de abril.
    $startsAt = CarbonImmutable::parse('2027-04-01 01:00:00');

    app(CreateBooking::class)->handle(Space::factory()->create()->id, $this->member->user_id, $startsAt, $startsAt->addHour());

    expect(Booking::count())->toBe(1);
});

it('el personal reserva sin membresía', function (GymRole $role) {
    $this->member->update(['role' => $role]);

    expect(enrollOn('2027-03-02')->status)->toBe(EnrollmentStatus::Confirmed);
})->with([GymRole::Instructor, GymRole::Reception, GymRole::Admin]);

it('calcula el último día según la duración', function (string $start, int $count, DurationUnit $unit, string $end) {
    $plan = MembershipPlan::factory()->create(['duration_count' => $count, 'duration_unit' => $unit]);

    expect($plan->lastDayFrom(CarbonImmutable::parse($start))->toDateString())->toBe($end);
})->with([
    ['2027-03-01', 1, DurationUnit::Month, '2027-03-31'],
    ['2026-12-30', 1, DurationUnit::Month, '2027-01-29'],
    ['2027-01-31', 1, DurationUnit::Month, '2027-02-27'],
    ['2027-03-15', 12, DurationUnit::Month, '2028-03-14'],
    ['2027-03-01', 1, DurationUnit::Day, '2027-03-01'],
    ['2027-03-01', 15, DurationUnit::Day, '2027-03-15'],
]);

it('registra el pago con el precio del plan y quién lo recibió', function () {
    $reception = actingInGym(GymRole::Reception);

    $membership = app(RegisterMembership::class)->handle($this->member->user_id, $this->plan->id, PaymentMethod::Yape, ' ab-123 ');
    $this->plan->update(['price_cents' => 20000, 'weekly_limit' => 1]);

    expect(Payment::sole()->only(['membership_id', 'amount_cents', 'method', 'operation_number', 'recorded_by']))->toBe([
        'membership_id' => $membership->id, 'amount_cents' => 9990, 'method' => PaymentMethod::Yape, 'operation_number' => 'AB-123', 'recorded_by' => $reception->user_id,
    ])->and($membership->refresh()->weekly_limit)->toBeNull();
});

it('exige un número de operación, y que no se haya usado', function () {
    $register = fn (PaymentMethod $method, ?string $number) => app(RegisterMembership::class)->handle($this->member->user_id, $this->plan->id, $method, $number);

    expect(fn () => $register(PaymentMethod::Plin, ' '))->toThrow(BusinessRuleException::class, 'Falta el número de operación');

    $first = $register(PaymentMethod::Plin, '777');
    expect(fn () => $register(PaymentMethod::Plin, '777'))->toThrow(BusinessRuleException::class, 'Ya se registró un pago con ese número de operación')
        ->and(Membership::count())->toBe(1);

    // Otro medio de pago tiene su propia numeración, y un pago anulado libera la suya.
    $register(PaymentMethod::Yape, '777');
    app(CancelMembership::class)->handle($first);
    $register(PaymentMethod::Plin, '777');

    expect(Payment::whereNull('voided_at')->count())->toBe(2);
});

it('renovar continúa donde termina lo ya pagado', function () {
    expect(period(pay()))->toBe(['2027-03-01', '2027-03-31'])
        ->and(period(pay()))->toBe(['2027-04-01', '2027-04-30'])
        ->and(enrollOn('2027-04-15')->status)->toBe(EnrollmentStatus::Confirmed);

    $this->travelTo('2027-06-10 12:00:00');
    expect(period(pay()))->toBe(['2027-06-10', '2027-07-09']);
});

it('rechaza un inicio pasado, un cruce, un plan desactivado o una persona suspendida', function () {
    pay('2027-03-10');

    expect(fn () => pay('2027-02-28'))->toThrow(BusinessRuleException::class, 'La membresía no puede empezar en el pasado')
        ->and(fn () => pay('2027-03-01'))->toThrow(BusinessRuleException::class, 'Se cruza con otra membresía, del 10/03/2027 al 09/04/2027');

    $this->plan->update(['is_active' => false]);
    expect(fn () => pay())->toThrow(BusinessRuleException::class, 'El plan no está activo');

    $this->member->update(['suspended_at' => now()]);
    expect(fn () => pay())->toThrow(BusinessRuleException::class, 'La persona no pertenece a este gimnasio o está suspendida');
});

it('el límite semanal suma clases y espacios, de lunes a domingo', function () {
    pay(plan: MembershipPlan::factory()->create(['weekly_limit' => 2]));
    enrollOn('2027-03-02');
    $booking = bookOn('2027-03-07');

    $message = 'El plan permite 2 por semana, entre clases y espacios, y ya están usadas';
    expect(fn () => enrollOn('2027-03-03'))->toThrow(BusinessRuleException::class, $message)
        ->and(fn () => bookOn('2027-03-03'))->toThrow(BusinessRuleException::class, $message)
        ->and(enrollOn('2027-03-08')->status)->toBe(EnrollmentStatus::Confirmed);

    // Cancelar devuelve el uso.
    $booking->update(['status' => 'CANCELLED']);
    expect(enrollOn('2027-03-03')->status)->toBe(EnrollmentStatus::Confirmed);
});

it('esperar un cupo cuenta hasta que la clase empieza', function () {
    pay(plan: MembershipPlan::factory()->create(['weekly_limit' => 1]));
    $full = classOn('2027-03-02', capacity: 1);
    app(EnrollInClass::class)->handle($full, joinGym()->user_id);
    app(EnrollInClass::class)->handle($full, $this->member->user_id);

    expect(fn () => enrollOn('2027-03-04'))->toThrow(BusinessRuleException::class, 'El plan permite 1');

    $this->travelTo($full->starts_at);
    expect(enrollOn('2027-03-04')->status)->toBe(EnrollmentStatus::Confirmed);
});

it('el cupo liberado salta a quien ya no tiene membresía para ese día', function () {
    $session = classOn('2027-03-10', capacity: 1);
    $confirmed = app(EnrollInClass::class)->handle($session, joinGym()->user_id);
    $membership = pay();
    $skipped = app(EnrollInClass::class)->handle($session, $this->member->user_id);
    $next = app(EnrollInClass::class)->handle($session, joinGym()->user_id);
    $membership->update(['ends_on' => '2027-03-05']);

    app(CancelEnrollment::class)->handle($confirmed);

    expect($skipped->refresh()->status)->toBe(EnrollmentStatus::Waitlisted)
        ->and($next->refresh()->status)->toBe(EnrollmentStatus::Confirmed);
});

it('congelar suma los días, mueve las renovaciones y cancela lo reservado en esos días', function () {
    [$current, $renewal] = [pay(), pay()];
    [$before, $during, $after] = [enrollOn('2027-03-04'), enrollOn('2027-03-05'), enrollOn('2027-03-15')];
    $booking = bookOn('2027-03-14');

    app(FreezeMembership::class)->handle($current, '2027-03-05', '2027-03-14');

    expect(period($current))->toBe(['2027-03-01', '2027-04-10'])
        ->and(period($renewal))->toBe(['2027-04-11', '2027-05-10'])
        ->and($before->refresh()->status)->toBe(EnrollmentStatus::Confirmed)
        ->and($during->refresh()->status)->toBe(EnrollmentStatus::Cancelled)
        ->and($after->refresh()->status)->toBe(EnrollmentStatus::Confirmed)
        ->and($booking->refresh()->status->value)->toBe('CANCELLED')
        ->and(fn () => enrollOn('2027-03-10'))->toThrow(BusinessRuleException::class, 'No hay una membresía vigente')
        ->and($current->status('2027-03-04'))->toBe(MembershipStatus::Active)
        ->and($current->status('2027-03-10'))->toBe(MembershipStatus::Frozen)
        ->and($current->status('2027-03-15'))->toBe(MembershipStatus::Active);
});

it('reanudar antes devuelve solo los días que no se usaron', function () {
    [$current, $renewal] = [pay(), pay()];
    app(FreezeMembership::class)->handle($current, '2027-03-05', '2027-03-14');
    $late = enrollOn('2027-05-09');

    $this->travelTo('2027-03-08 12:00:00');
    app(ResumeMembership::class)->handle($current);

    // Se congelaron el 5, el 6 y el 7.
    expect(period($current))->toBe(['2027-03-01', '2027-04-03'])
        ->and(period($renewal))->toBe(['2027-04-04', '2027-05-03'])
        ->and($late->refresh()->status)->toBe(EnrollmentStatus::Cancelled)
        ->and(enrollOn('2027-03-08')->status)->toBe(EnrollmentStatus::Confirmed);
});

it('quitar un congelamiento que no empezó deja todo como estaba', function () {
    [$current, $renewal] = [pay(), pay('2027-04-05')];
    app(FreezeMembership::class)->handle($current, '2027-03-20', '2027-03-29');
    // Había 4 días libres antes de la renovación: solo se mueve lo necesario.
    expect(period($renewal))->toBe(['2027-04-11', '2027-05-10']);

    app(ResumeMembership::class)->handle($current);

    expect(period($current))->toBe(['2027-03-01', '2027-03-31'])->and($current->freezes()->count())->toBe(0);
});

it('rechaza congelamientos que no corresponden', function () {
    $membership = pay();
    $freeze = fn (string $from, string $to) => fn () => app(FreezeMembership::class)->handle($membership, $from, $to);

    expect($freeze('2027-02-28', '2027-03-05'))->toThrow(BusinessRuleException::class, 'El congelamiento debe empezar entre hoy y el vencimiento')
        ->and($freeze('2027-04-01', '2027-04-05'))->toThrow(BusinessRuleException::class, 'El congelamiento debe empezar entre hoy y el vencimiento')
        ->and($freeze('2027-03-05', '2027-03-04'))->toThrow(BusinessRuleException::class, 'Se puede congelar entre 1 y 90 días')
        ->and($freeze('2027-03-05', '2027-06-03'))->toThrow(BusinessRuleException::class, 'Se puede congelar entre 1 y 90 días')
        ->and(fn () => app(ResumeMembership::class)->handle($membership))->toThrow(BusinessRuleException::class, 'La membresía no está congelada');

    $freeze('2027-03-05', '2027-03-06')();
    expect($freeze('2027-03-10', '2027-03-11'))->toThrow(BusinessRuleException::class, 'La membresía ya tiene un congelamiento');

    $this->travelTo('2027-07-01 12:00:00');
    expect($freeze('2027-07-01', '2027-07-02'))->toThrow(BusinessRuleException::class, 'Solo se congela una membresía vigente');
});

it('anular quita la membresía, anula el pago y cancela lo reservado', function () {
    $membership = pay();
    $enrollment = enrollOn('2027-03-05');

    app(CancelMembership::class)->handle($membership);

    expect($membership->refresh()->status('2027-03-01'))->toBe(MembershipStatus::Cancelled)
        ->and(Payment::sole()->voided_at)->not->toBeNull()
        ->and($enrollment->refresh()->status)->toBe(EnrollmentStatus::Cancelled)
        ->and(fn () => app(CancelMembership::class)->handle($membership))->toThrow(BusinessRuleException::class, 'La membresía ya está anulada')
        ->and(period(pay()))->toBe(['2027-03-01', '2027-03-31']);
});

it('muestra las membresías propias y los planes a la venta', function () {
    $current = pay();
    pay();
    app(CancelMembership::class)->handle(pay());
    app(FreezeMembership::class)->handle($current, '2027-03-01', '2027-03-02');
    Membership::factory()->create();
    MembershipPlan::where('name', '!=', 'Mensual')->update(['is_active' => false]);
    Sanctum::actingAs($this->member->user);

    $response = $this->getJson('/api/gyms/central/memberships/mine')->assertOk()->assertJsonCount(2);
    expect($response->json('*.status'))->toBe(['UPCOMING', 'FROZEN'])
        ->and($response->json('1'))->toBe([
            'id' => $current->id, 'planName' => 'Mensual', 'status' => 'FROZEN', 'startsOn' => '2027-03-01', 'endsOn' => '2027-04-02',
            'weeklyLimit' => null, 'freeze' => ['startsOn' => '2027-03-01', 'endsOn' => '2027-03-02'],
        ]);

    $this->getJson('/api/gyms/central/plans')->assertOk()->assertExactJson([[
        'id' => $this->plan->id, 'name' => 'Mensual', 'priceCents' => 9990, 'durationCount' => 1, 'durationUnit' => 'MONTH', 'weeklyLimit' => null,
    ]]);
});

it('documenta los campos de membresías y planes', function () {
    pay();
    Sanctum::actingAs($this->member->user);
    $schemas = json_decode(file_get_contents(public_path('docs/openapi.json')), true)['components']['schemas'];

    expect(array_keys($this->getJson('/api/gyms/central/memberships/mine')->json('0')))->toBe(array_keys($schemas['Membership']['properties']))
        ->and(array_keys($this->getJson('/api/gyms/central/plans')->json('0')))->toBe(array_keys($schemas['MembershipPlan']['properties']))
        ->and($schemas['Membership']['properties']['status']['enum'])->toBe(array_column(MembershipStatus::cases(), 'value'))
        ->and($schemas['MembershipPlan']['properties']['durationUnit']['enum'])->toBe(array_column(DurationUnit::cases(), 'value'));
});

it('registra pagos, congelamientos y anulaciones', function () {
    $membership = pay();
    app(FreezeMembership::class)->handle($membership, '2027-03-05', '2027-03-14');
    app(ResumeMembership::class)->handle($membership);
    app(CancelMembership::class)->handle($membership);

    $activities = Activity::whereIn('subject_type', ['Membership', 'MembershipFreeze'])->orderBy('id')->get();

    expect($activities->map->summary()->all())->toBe(['Creó', 'Congeló', 'Extendió', 'Acortó', 'Anuló'])
        ->and($activities[1]->subject_label)->toBe("{$this->member->user->name} · Mensual · 05/03/2027 al 14/03/2027")
        ->and($activities[2]->detail())->toBe('vencimiento: 31/03/2027 → 10/04/2027');
});
