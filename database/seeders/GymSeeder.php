<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Gym;
use Illuminate\Database\Seeder;

class GymSeeder extends Seeder
{
    public function run(): void
    {
        // Dos gimnasios de ejemplo, para notar enseguida si sus datos se mezclan.
        Gym::firstOrCreate(['slug' => 'gimnasio-central'], ['name' => 'Gimnasio Central']);
        Gym::firstOrCreate(['slug' => 'gimnasio-norte'], ['name' => 'Gimnasio Norte']);
    }
}
