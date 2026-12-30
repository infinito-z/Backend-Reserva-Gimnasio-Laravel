<?php

declare(strict_types=1);

namespace App\Actions;

use App\Exceptions\BusinessRuleException;
use App\Models\GymMember;
use App\Models\Membership;
use App\Support\CurrentGym;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** Termina hoy el congelamiento en curso, o quita el programado. Los días sin usar se restan del vencimiento. */
class ResumeMembership
{
    public function __construct(
        private readonly CurrentGym $currentGym,
        private readonly MoveMembershipEnd $moveMembershipEnd,
        private readonly ReleaseUncoveredReservations $releaseUncoveredReservations,
    ) {}

    public function handle(Membership $membership): void
    {
        DB::transaction(function () use ($membership): void {
            GymMember::lockForUpdate()->where('user_id', $membership->user_id)->sole();
            $current = Membership::notCancelled()->with('freezes')->findOrFail($membership->id);
            $today = $this->currentGym->today();
            $freeze = $current->pendingFreeze($today) ?? throw new BusinessRuleException('La membresía no está congelada');

            $firstUnused = max($today, $freeze->starts_on);
            $unusedDays = (int) CarbonImmutable::parse($firstUnused)->diffInDays(CarbonImmutable::parse($freeze->ends_on)) + 1;

            // El registro conserva el congelamiento original; aquí solo queda lo que se usó.
            $firstUnused === $freeze->starts_on
                ? $freeze->delete()
                : $freeze->updateQuietly(['ends_on' => CarbonImmutable::parse($firstUnused)->subDay()->toDateString()]);

            $this->moveMembershipEnd->handle($current, -$unusedDays);
        });

        $this->releaseUncoveredReservations->handle($membership->user_id);
    }
}
