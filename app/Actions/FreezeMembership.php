<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\MembershipStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\GymMember;
use App\Models\Membership;
use App\Support\CurrentGym;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** Detiene una membresía por unos días y los suma a su vencimiento. */
class FreezeMembership
{
    public const MAX_DAYS = 90;

    public function __construct(
        private readonly CurrentGym $currentGym,
        private readonly MoveMembershipEnd $moveMembershipEnd,
        private readonly ReleaseUncoveredReservations $releaseUncoveredReservations,
    ) {}

    /** Fechas AAAA-MM-DD, ambas inclusive. */
    public function handle(Membership $membership, string $startsOn, string $endsOn): void
    {
        $days = (int) CarbonImmutable::parse($startsOn)->diffInDays(CarbonImmutable::parse($endsOn)) + 1;

        if ($days < 1 || $days > self::MAX_DAYS) {
            throw new BusinessRuleException('Se puede congelar entre 1 y '.self::MAX_DAYS.' días');
        }

        DB::transaction(function () use ($membership, $startsOn, $endsOn, $days): void {
            GymMember::lockForUpdate()->where('user_id', $membership->user_id)->sole();
            $current = Membership::with('freezes')->findOrFail($membership->id);
            $today = $this->currentGym->today();

            if (! in_array($current->status($today), [MembershipStatus::Active, MembershipStatus::Frozen], true)) {
                throw new BusinessRuleException('Solo se congela una membresía vigente');
            }

            if ($current->pendingFreeze($today) !== null) {
                throw new BusinessRuleException('La membresía ya tiene un congelamiento. Reanúdala antes de crear otro');
            }

            if ($startsOn < $today || $startsOn > $current->ends_on) {
                throw new BusinessRuleException('El congelamiento debe empezar entre hoy y el vencimiento');
            }

            $current->freezes()->create(['starts_on' => $startsOn, 'ends_on' => $endsOn]);
            $this->moveMembershipEnd->handle($current, $days);
        });

        $this->releaseUncoveredReservations->handle($membership->user_id);
    }
}
