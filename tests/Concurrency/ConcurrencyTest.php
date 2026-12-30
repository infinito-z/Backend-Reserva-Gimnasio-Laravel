<?php

use App\Actions\EnrollInClass;
use App\Enums\EnrollmentStatus;
use App\Enums\GymRole;
use App\Models\Activity;
use App\Models\Booking;
use App\Models\ClassSchedule;
use App\Models\ClassSession;
use App\Models\ClassType;
use App\Models\Enrollment;
use App\Models\Gym;
use App\Models\GymMember;
use App\Models\Space;
use App\Models\User;
use App\Support\CurrentGym;
use Illuminate\Process\Pool;
use Illuminate\Support\Facades\Process;

beforeEach(fn () => useGym());

// Los otros procesos solo ven datos confirmados, así que aquí no hay transacción que revertir.
afterEach(function () {
    foreach ([Activity::class, Enrollment::class, ClassSession::class, ClassSchedule::class, ClassType::class, Booking::class, Space::class, GymMember::class, User::class, Gym::class] as $model) {
        $model::query()->delete();
    }
});

/**
 * Ejecuta cada acción en su propio proceso, todas en el mismo instante.
 *
 * @param  list<list<string>>  $actions
 * @return array<string, int> Cuántas veces salió cada resultado.
 */
function runAtOnce(array $actions): array
{
    $gymId = app(CurrentGym::class)->id();
    $startAt = (string) (microtime(true) + 4);

    $results = Process::concurrently(function (Pool $pool) use ($actions, $gymId, $startAt) {
        foreach ($actions as $action) {
            $pool->env([
                'APP_ENV' => 'testing',
                'DB_DATABASE' => config('database.connections.mysql.database'),
            ])->command([PHP_BINARY, __DIR__.'/run-action.php', $gymId, $startAt, ...$action]);
        }
    });

    return $results->collect()->map(fn ($result) => trim($result->output().$result->errorOutput()))->countBy()->all();
}

it('acepta una sola reserva cuando varias llegan a la vez', function () {
    $userId = joinGym()->user_id;

    foreach (range(1, 3) as $round) {
        $space = Space::factory()->create();

        expect(runAtOnce(array_fill(0, 8, ['book', $space->id, $userId])))->toEqual(['booked' => 1, 'rejected' => 7])
            ->and($space->bookings()->count())->toBe(1);
    }
});

it('una clase y una reserva simultáneas no ocupan el mismo lugar', function () {
    $userId = joinGym(GymRole::Instructor)->user_id;
    $typeId = ClassType::factory()->create()->id;

    foreach (range(1, 3) as $round) {
        $space = Space::factory()->create();
        $results = runAtOnce([
            ...array_fill(0, 4, ['book', $space->id, $userId]),
            ...array_fill(0, 4, ['schedule', $space->id, $userId, $typeId]),
        ]);

        expect($results['rejected'] ?? 0)->toBe(7)
            ->and($space->bookings()->count() + $space->classSchedules()->count())->toBe(1);
    }
});

it('con un cupo entra una sola persona y el resto queda en espera, en orden', function () {
    foreach (range(1, 3) as $round) {
        $session = ClassSession::factory()->create(['capacity' => 1]);
        $actions = collect(range(1, 8))->map(fn () => ['enroll', $session->id, joinGym()->user_id])->all();

        expect(runAtOnce($actions))->toEqual(['CONFIRMED' => 1, 'WAITLISTED' => 7])
            ->and($session->enrollments()->whereNotNull('waitlist_order')->orderBy('waitlist_order')->pluck('waitlist_order')->all())->toBe(range(1, 7));
    }
});

it('no pierde ni duplica cupos cuando unos cancelan y otros se inscriben a la vez', function () {
    foreach (range(1, 3) as $round) {
        $session = ClassSession::factory()->create(['capacity' => 3]);
        $enrollments = collect(range(1, 5))->map(fn () => app(EnrollInClass::class)->handle($session, joinGym()->user_id));

        $results = runAtOnce([
            ...$enrollments->take(3)->map(fn (Enrollment $enrollment) => ['cancel', $enrollment->id])->all(),
            ...collect(range(1, 5))->map(fn () => ['enroll', $session->id, joinGym()->user_id])->all(),
        ]);

        // Entran las dos personas que ya esperaban y la primera de las nuevas.
        expect($results['cancelled'])->toBe(3)
            ->and($session->enrollments()->where('status', EnrollmentStatus::Confirmed)->count())->toBe(3)
            ->and($session->enrollments()->where('status', EnrollmentStatus::Waitlisted)->count())->toBe(4)
            ->and($enrollments[3]->refresh()->status)->toBe(EnrollmentStatus::Confirmed)
            ->and($enrollments[4]->refresh()->status)->toBe(EnrollmentStatus::Confirmed);
    }
});
