<?php

use App\Models\Booking;
use App\Models\Gym;
use App\Models\Space;
use Illuminate\Process\Pool;
use Illuminate\Support\Facades\Process;

beforeEach(fn () => useGym());

// Los otros procesos solo ven datos confirmados, así que aquí no hay transacción que revertir.
afterEach(function () {
    Booking::query()->delete();
    Space::query()->delete();
    Gym::query()->delete();
});

it('acepta una sola reserva cuando varias llegan a la vez', function () {
    $attempts = 8;

    foreach (range(1, 3) as $round) {
        $space = Space::factory()->create();
        $startAt = (string) (microtime(true) + 4);

        $results = Process::concurrently(function (Pool $pool) use ($attempts, $space, $startAt) {
            foreach (range(1, $attempts) as $i) {
                $pool->env([
                    'APP_ENV' => 'testing',
                    'DB_DATABASE' => config('database.connections.mysql.database'),
                ])->command([PHP_BINARY, __DIR__.'/create-booking.php', $space->gym_id, $space->id, $startAt]);
            }
        });

        $outputs = $results->collect()->map(fn ($result) => trim($result->output().$result->errorOutput()))->countBy();

        expect($outputs->all())->toEqual(['created' => 1, 'rejected' => $attempts - 1])
            ->and($space->bookings()->count())->toBe(1);
    }
});
