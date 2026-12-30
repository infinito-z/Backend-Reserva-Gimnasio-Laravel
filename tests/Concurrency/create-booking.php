<?php

/**
 * Proceso independiente que intenta una reserva en el instante indicado.
 * Uso: php create-booking.php <gymId> <spaceId> <instante unix con decimales>
 */

use App\Actions\CreateBooking;
use App\Exceptions\BusinessRuleException;
use App\Models\Gym;
use App\Support\CurrentGym;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

[, $gymId, $spaceId, $startAt] = $argv;

$app->make(CurrentGym::class)->set(Gym::findOrFail($gymId));

$startsAt = CarbonImmutable::parse('2035-01-01 14:00:00');
$action = $app->make(CreateBooking::class);

// Conecta antes de esperar para que todos los procesos compitan a la vez.
DB::connection()->getPdo();

if (microtime(true) >= (float) $startAt) {
    exit('late');
}

time_sleep_until((float) $startAt);

try {
    $action->handle($spaceId, '00000000-0000-0000-0000-000000000001', $startsAt, $startsAt->addHour());
    echo 'created';
} catch (BusinessRuleException) {
    echo 'rejected';
}
