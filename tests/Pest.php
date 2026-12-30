<?php

use App\Enums\GymRole;
use App\Models\Gym;
use App\Models\GymMember;
use App\Models\User;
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

/** Agrega una persona al gimnasio actual. Con un id conocido, la reutiliza en varios gimnasios. */
function joinGym(GymRole $role = GymRole::Member, ?string $userId = null): GymMember
{
    $user = $userId === null
        ? User::factory()->create()
        : User::find($userId) ?? User::factory()->create(['id' => $userId]);

    return GymMember::factory()->for($user)->role($role)->create();
}
