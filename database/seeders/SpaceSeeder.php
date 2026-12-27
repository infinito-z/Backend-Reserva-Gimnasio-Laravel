<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\SpaceType;
use App\Models\Space;
use Illuminate\Database\Seeder;

class SpaceSeeder extends Seeder
{
    public function run(): void
    {
        $spaces = [
            ['Gimnasio Principal', 'Área de pesas y máquinas de cardio', 25, SpaceType::GymArea],
            ['Estudio de Yoga', 'Sala para yoga, pilates y meditación', 20, SpaceType::MeetingRoom],
            ['Sala Pesas', 'Pesas de 1-10 kilos', 10, SpaceType::GymArea],
        ];

        // Se puede ejecutar varias veces sin duplicar ni pisar cambios.
        foreach ($spaces as [$name, $description, $capacity, $type]) {
            Space::firstOrCreate(['name' => $name], compact('description', 'capacity', 'type'));
        }
    }
}
