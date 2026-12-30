<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\GymMember;
use Illuminate\Support\Facades\DB;

/** Solo afecta a este gimnasio. Sus reservas se conservan. */
class SuspendMember
{
    public function __construct(private readonly EnsureAdminRemains $ensureAdminRemains) {}

    public function handle(GymMember $member): void
    {
        DB::transaction(function () use ($member): void {
            $this->ensureAdminRemains->without($member);

            $member->update(['suspended_at' => $member->suspended_at ?? now()]);
        });
    }
}
