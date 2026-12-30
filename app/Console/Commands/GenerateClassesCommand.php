<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\GenerateClassSessions;
use App\Models\ClassSchedule;
use App\Models\Gym;
use App\Support\CurrentGym;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

#[Signature('classes:generate')]
#[Description('Publica las clases de las próximas semanas en todos los gimnasios activos')]
class GenerateClassesCommand extends Command
{
    public function handle(CurrentGym $currentGym, GenerateClassSessions $generate): int
    {
        $created = 0;
        $failed = false;

        foreach (Gym::active()->orderBy('slug')->get() as $gym) {
            // Un error en un gimnasio no deja sin clases a los demás.
            try {
                $created += $currentGym->run($gym, fn (): int => ClassSchedule::active()->get()->sum(fn (ClassSchedule $schedule): int => $generate->handle($schedule)));
            } catch (Throwable $exception) {
                report($exception);
                $this->error("Falló en {$gym->slug}: {$exception->getMessage()}");
                $failed = true;
            }
        }

        $this->info("Clases creadas: {$created}");

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
