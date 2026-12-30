<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\GymRole;
use App\Models\Gym;
use App\Models\GymMember;
use App\Models\User;
use App\Support\CurrentGym;
use Illuminate\Database\Seeder;

/** Cuentas de ejemplo con una contraseña conocida. Solo para desarrollo. */
class DemoUserSeeder extends Seeder
{
    private const USERS = [
        ['Alma Admin', 'admin@central.test', ['gimnasio-central' => GymRole::Admin]],
        ['Rosa Recepción', 'recepcion@central.test', ['gimnasio-central' => GymRole::Reception]],
        ['Iván Instructor', 'instructor@central.test', ['gimnasio-central' => GymRole::Instructor, 'gimnasio-norte' => GymRole::Member]],
        ['Saúl Socio', 'socio@central.test', ['gimnasio-central' => GymRole::Member]],
        ['Sara Socia', 'socia@central.test', ['gimnasio-central' => GymRole::Member]],
        ['Aldo Admin', 'admin@norte.test', ['gimnasio-norte' => GymRole::Admin]],
    ];

    public function run(CurrentGym $currentGym): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        if (User::where('email', 'plataforma@demo.test')->doesntExist()) {
            User::factory()->create(['name' => 'Paula Plataforma', 'email' => 'plataforma@demo.test'])
                ->forceFill(['is_platform_admin' => true])
                ->save();
        }

        foreach (self::USERS as [$name, $email, $roles]) {
            $user = User::where('email', $email)->first()
                ?? User::factory()->create(compact('name', 'email'));

            foreach ($roles as $slug => $role) {
                $currentGym->run(
                    Gym::where('slug', $slug)->firstOrFail(),
                    fn () => GymMember::firstOrCreate(['user_id' => $user->id], ['role' => $role]),
                );
            }
        }
    }
}
