<?php

use App\Enums\GymRole;
use App\Models\Gym;
use App\Models\GymMember;
use App\Models\User;
use App\Support\CurrentGym;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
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

/** Inicia sesión como alguien del gimnasio actual, con el rol indicado. */
function actingInGym(GymRole $role = GymRole::Member, ?string $userId = null): GymMember
{
    $member = joinGym($role, $userId);
    Sanctum::actingAs($member->user);

    return $member;
}

/** Deja listo el panel del gimnasio actual, con la sesión de alguien con el rol indicado. */
function actingInPanel(GymRole $role): GymMember
{
    $member = joinGym($role);
    test()->actingAs($member->user, 'web');
    Filament::setCurrentPanel('gym');
    Filament::setTenant(app(CurrentGym::class)->get(), isQuiet: true);
    app(CurrentGym::class)->setMember($member);

    return $member;
}
