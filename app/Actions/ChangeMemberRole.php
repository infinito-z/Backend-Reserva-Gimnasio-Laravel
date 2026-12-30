<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\GymRole;
use App\Models\GymMember;
use Illuminate\Support\Facades\DB;

class ChangeMemberRole
{
    public function __construct(private readonly EnsureAdminRemains $ensureAdminRemains) {}

    public function handle(GymMember $member, GymRole $role): void
    {
        DB::transaction(function () use ($member, $role): void {
            if ($role !== GymRole::Admin) {
                $this->ensureAdminRemains->without($member);
            }

            $member->update(['role' => $role]);
        });
    }
}
