<?php

use App\Models\Space;
use Database\Seeders\DatabaseSeeder;

it('carga los espacios iniciales sin duplicarlos', function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    expect(Space::withoutGlobalScope('gym')->count())->toBe(5);
});
