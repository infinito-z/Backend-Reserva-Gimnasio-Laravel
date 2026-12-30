<?php

use App\Models\Gym;
use App\Support\CurrentGym;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature', 'Contract');
pest()->extend(TestCase::class)->use(DatabaseTruncation::class)->in('Concurrency');

/** Crea un gimnasio y lo deja como actual, para preparar datos de prueba en él. */
function useGym(string $slug = 'central'): Gym
{
    $gym = Gym::factory()->create(['slug' => $slug]);
    app(CurrentGym::class)->set($gym);

    return $gym;
}
