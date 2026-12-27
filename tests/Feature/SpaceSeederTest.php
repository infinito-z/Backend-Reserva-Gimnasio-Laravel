<?php

use App\Models\Space;
use Database\Seeders\SpaceSeeder;

it('carga los espacios iniciales sin duplicarlos', function () {
    $this->seed(SpaceSeeder::class);
    $this->seed(SpaceSeeder::class);

    expect(Space::active()->count())->toBe(3);
});
