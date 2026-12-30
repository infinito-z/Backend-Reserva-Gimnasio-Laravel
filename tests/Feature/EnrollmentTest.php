<?php

use App\Actions\CancelClassSession;
use App\Actions\CancelEnrollment;
use App\Actions\EnrollInClass;
use App\Enums\EnrollmentStatus;
use App\Enums\GymRole;
use App\Exceptions\BusinessRuleException;
use App\Models\Activity;
use App\Models\ClassSession;
use App\Models\Enrollment;
use App\Models\GymMember;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->travelTo('2027-03-01 12:00:00');
    useGym();
    $this->session = ClassSession::factory()->create(['capacity' => 1]);
});

function enroll(?GymMember $member = null): Enrollment
{
    return app(EnrollInClass::class)->handle(test()->session, ($member ?? joinGym())->user_id);
}

/** Puesto en la lista de espera; vacío si no espera. */
function positionOf(Enrollment $enrollment): ?int
{
    return Enrollment::withWaitlistPosition()->findOrFail($enrollment->id)->waitlistPosition();
}

it('inscribe hasta llenar los cupos y luego pone en espera, en orden', function () {
    $me = actingInGym();
    $url = "/api/gyms/central/sessions/{$this->session->id}/enrollments";

    $this->postJson($url)->assertCreated()->assertJson([
        'sessionId' => $this->session->id, 'userId' => $me->user_id, 'status' => 'CONFIRMED', 'waitlistPosition' => null,
        'session' => ['confirmedCount' => 1, 'waitlistedCount' => 0, 'capacity' => 1],
    ]);

    foreach ([1, 2] as $position) {
        actingInGym();
        $this->postJson($url)->assertCreated()->assertJson(['status' => 'WAITLISTED', 'waitlistPosition' => $position]);
    }
});

it('al liberarse un cupo pasa al primero de la fila y los demás avanzan', function () {
    [$first, $second, $third] = [enroll(), enroll(), enroll()];
    $owner = GymMember::where('user_id', $first->user_id)->sole()->user;
    Sanctum::actingAs($owner);

    $this->deleteJson("/api/gyms/central/enrollments/{$first->id}")->assertNoContent();

    expect($first->refresh()->status)->toBe(EnrollmentStatus::Cancelled)
        ->and($second->refresh()->status)->toBe(EnrollmentStatus::Confirmed)
        ->and($third->refresh()->status)->toBe(EnrollmentStatus::Waitlisted)
        ->and(positionOf($third))->toBe(1);
});

it('quien deja la lista de espera no da cupos', function () {
    [$confirmed, $waiting, $last] = [enroll(), enroll(), enroll()];

    app(CancelEnrollment::class)->handle($waiting);

    expect($confirmed->refresh()->status)->toBe(EnrollmentStatus::Confirmed)
        ->and($last->refresh()->status)->toBe(EnrollmentStatus::Waitlisted)
        ->and(positionOf($last))->toBe(1);
});

it('quien vuelve a inscribirse va al final de la fila', function () {
    $member = joinGym();
    $first = enroll($member);
    [, $third] = [enroll(), enroll()];
    app(CancelEnrollment::class)->handle($first);

    $again = enroll($member);

    expect($again->id)->toBe($first->id)
        ->and(positionOf($third))->toBe(1)
        ->and(positionOf($again))->toBe(2)
        ->and(Enrollment::count())->toBe(3);
});

it('el cupo no pasa a una persona suspendida', function () {
    $suspended = joinGym();
    [$confirmed, $skipped, $next] = [enroll(), enroll($suspended), enroll()];
    $suspended->update(['suspended_at' => now()]);

    app(CancelEnrollment::class)->handle($confirmed);

    expect($skipped->refresh()->status)->toBe(EnrollmentStatus::Waitlisted)
        ->and($next->refresh()->status)->toBe(EnrollmentStatus::Confirmed);
});

it('rechaza inscripciones que no corresponden', function (Closure $prepare, string $message) {
    $member = joinGym();
    $prepare->call($this, $member);

    expect(fn () => enroll($member))->toThrow(BusinessRuleException::class, $message);
})->with([
    'repetida' => [fn ($member) => enroll($member), 'Ya hay una inscripción en esta clase'],
    'repetida en espera' => [function ($member) {
        enroll();
        enroll($member);
    }, 'Ya hay una inscripción en esta clase'],
    'clase cancelada' => [fn () => app(CancelClassSession::class)->handle($this->session), 'La clase ya empezó o está cancelada'],
    'clase empezada' => [fn () => $this->travelTo($this->session->starts_at), 'La clase ya empezó o está cancelada'],
    'suspendida' => [fn ($member) => $member->update(['suspended_at' => now()]), 'La persona no pertenece a este gimnasio o está suspendida'],
]);

it('no se cancela dos veces ni después de empezar', function () {
    [$first, $second] = [enroll(), enroll()];
    app(CancelEnrollment::class)->handle($first);

    expect(fn () => app(CancelEnrollment::class)->handle($first))->toThrow(BusinessRuleException::class, 'La inscripción ya está cancelada');

    $this->travelTo($this->session->starts_at);
    expect(fn () => app(CancelEnrollment::class)->handle($second))->toThrow(BusinessRuleException::class, 'La clase ya empezó o está cancelada');
});

it('lista las inscripciones propias, de la más reciente a la más antigua y sin las canceladas', function () {
    $me = actingInGym();
    enroll();
    $waiting = enroll($me);
    $later = ClassSession::factory()->create(['starts_at' => $this->session->starts_at->addWeek()]);
    $confirmed = app(EnrollInClass::class)->handle($later, $me->user_id);
    $dropped = app(EnrollInClass::class)->handle(ClassSession::factory()->create(), $me->user_id);
    app(CancelEnrollment::class)->handle($dropped);

    $response = $this->getJson('/api/gyms/central/enrollments/mine')->assertOk();

    expect($response->json('*.id'))->toBe([$confirmed->id, $waiting->id])
        ->and($response->json('*.waitlistPosition'))->toBe([null, 1])
        ->and($response->json('1.session.name'))->toBe($this->session->classType->name);
});

it('registra las inscripciones y a quién se le dio el cupo', function () {
    $reception = actingInGym(GymRole::Reception);
    [$first, $second] = [enroll(), enroll()];
    app(CancelEnrollment::class)->handle($first);

    $summaries = Activity::where('subject_type', 'Enrollment')->get()
        ->groupBy('subject_id')->map(fn ($activities) => $activities->sortBy('id')->map->summary()->values()->all());

    expect($summaries[$first->id])->toBe(['Creó', 'Canceló'])
        ->and($summaries[$second->id])->toBe(['Creó', 'Dio un cupo'])
        ->and(Activity::where('subject_type', 'Enrollment')->pluck('user_id')->unique()->all())->toBe([$reception->user_id]);
});
