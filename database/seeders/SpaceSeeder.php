<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\SpaceType;
use App\Models\Gym;
use App\Models\Space;
use App\Support\CurrentGym;
use Illuminate\Database\Seeder;

class SpaceSeeder extends Seeder
{
    private const SPACES = [
        'gimnasio-central' => [
            ['Gimnasio Principal', 'Área de pesas y máquinas de cardio', 25, SpaceType::GymArea],
            ['Estudio de Yoga', 'Sala para yoga, pilates y meditación', 20, SpaceType::MeetingRoom],
            ['Sala Pesas', 'Pesas de 1-10 kilos', 10, SpaceType::GymArea],
        ],
        'gimnasio-norte' => [
            ['Sala Pesas', 'Pesas libres y racks', 15, SpaceType::GymArea],
            ['Zona Funcional', 'Entrenamiento en circuito', 12, SpaceType::TrainingZone],
        ],
    ];

    public function run(CurrentGym $currentGym): void
    {
        foreach (self::SPACES as $slug => $spaces) {
            $currentGym->run(Gym::where('slug', $slug)->firstOrFail(), function () use ($spaces): void {
                // Se puede ejecutar varias veces sin duplicar ni pisar cambios.
                foreach ($spaces as [$name, $description, $capacity, $type]) {
                    Space::firstOrCreate(['name' => $name], compact('description', 'capacity', 'type'));
                }
            });
        }
    }
}
