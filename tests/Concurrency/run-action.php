<?php

/**
 * Proceso independiente que ejecuta una acción en el instante indicado.
 * Uso: php run-action.php <gymId> <instante unix con decimales> <acción> [datos...]
 */

use App\Actions\CancelEnrollment;
use App\Actions\CreateBooking;
use App\Actions\CreateClassSchedule;
use App\Actions\EnrollInClass;
use App\Actions\RegisterMembership;
use App\Enums\PaymentMethod;
use App\Exceptions\BusinessRuleException;
use App\Models\ClassSession;
use App\Models\Enrollment;
use App\Models\Gym;
use App\Support\CurrentGym;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

[, $gymId, $startAt, $action] = $argv;
$data = array_slice($argv, 4);

$app->make(CurrentGym::class)->set(Gym::findOrFail($gymId));

// Lunes 1 de enero de 2035, 09:00 en Lima.
$monday = CarbonImmutable::parse('2035-01-01 14:00:00');

$run = match ($action) {
    'book' => function () use ($app, $data, $monday) {
        $app->make(CreateBooking::class)->handle($data[0], $data[1], $monday, $monday->addHour());

        return 'booked';
    },
    'schedule' => function () use ($app, $data) {
        $app->make(CreateClassSchedule::class)->handle($data[2], $data[0], $data[1], 1, '09:00', 1);

        return 'scheduled';
    },
    'enroll' => function () use ($app, $data) {
        return $app->make(EnrollInClass::class)->handle(ClassSession::findOrFail($data[0]), $data[1])->status->value;
    },
    'pay' => function () use ($app, $data) {
        $app->make(RegisterMembership::class)->handle($data[0], $data[1], PaymentMethod::Cash);

        return 'paid';
    },
    'cancel' => function () use ($app, $data) {
        $app->make(CancelEnrollment::class)->handle(Enrollment::findOrFail($data[0]));

        return 'cancelled';
    },
};

// Conecta antes de esperar para que todos los procesos compitan a la vez.
DB::connection()->getPdo();

if (microtime(true) >= (float) $startAt) {
    exit('late');
}

time_sleep_until((float) $startAt);

try {
    echo $run();
} catch (BusinessRuleException) {
    echo 'rejected';
}
