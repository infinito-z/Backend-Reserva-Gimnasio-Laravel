<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Actions\CreateClassSchedule;
use App\Actions\SaveClassType;
use App\Enums\Difficulty;
use App\Models\ClassSchedule;
use App\Models\ClassType;
use App\Models\Gym;
use App\Models\Space;
use App\Models\User;
use App\Support\CurrentGym;
use Illuminate\Database\Seeder;

/** Clases de ejemplo. Solo para desarrollo: las dictan las cuentas de DemoUserSeeder. */
class ClassSeeder extends Seeder
{
    /** Tipo, minutos, dificultad, descripción, espacio, cupos y [días, hora] de cada horario. */
    private const CLASSES = [
        'gimnasio-central' => ['instructor@central.test', [
            ['Yoga', 60, Difficulty::Beginner, 'Posturas y respiración, sin experiencia previa.', 'Estudio de Yoga', 12, [[1, '07:00'], [3, '07:00'], [5, '07:00']]],
            ['Pilates', 50, Difficulty::Intermediate, 'Fuerza y control del centro del cuerpo.', 'Estudio de Yoga', 10, [[2, '18:00'], [4, '18:00']]],
            ['Funcional', 45, Difficulty::Advanced, 'Circuito de alta intensidad.', 'Gimnasio Principal', 2, [[1, '19:00'], [3, '19:00'], [6, '09:00']]],
        ]],
        'gimnasio-norte' => ['admin@norte.test', [
            ['Funcional', 60, Difficulty::Intermediate, 'Circuito con peso corporal.', 'Zona Funcional', 12, [[2, '19:00'], [4, '19:00']]],
        ]],
    ];

    public function run(CurrentGym $currentGym, SaveClassType $saveClassType, CreateClassSchedule $createClassSchedule): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        foreach (self::CLASSES as $slug => [$email, $classes]) {
            $instructorId = User::where('email', $email)->sole()->id;

            $currentGym->run(Gym::where('slug', $slug)->sole(), function () use ($classes, $instructorId, $saveClassType, $createClassSchedule): void {
                if (ClassSchedule::exists()) {
                    return;
                }

                foreach ($classes as [$name, $minutes, $difficulty, $description, $space, $capacity, $times]) {
                    $type = $saveClassType->handle(ClassType::firstOrNew(['name' => $name]), $name, $description, $minutes, $difficulty);

                    foreach ($times as [$weekday, $startTime]) {
                        $createClassSchedule->handle($type->id, Space::where('name', $space)->sole()->id, $instructorId, $weekday, $startTime, $capacity);
                    }
                }
            });
        }
    }
}
