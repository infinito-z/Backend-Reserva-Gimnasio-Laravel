<?php

declare(strict_types=1);

namespace App\Actions;

use App\Exceptions\BusinessRuleException;
use App\Models\GymMember;
use App\Models\Membership;
use Illuminate\Support\Facades\DB;

/** Anula una membresía registrada por error, junto con su pago. */
class CancelMembership
{
    public function __construct(private readonly ReleaseUncoveredReservations $releaseUncoveredReservations) {}

    public function handle(Membership $membership): void
    {
        DB::transaction(function () use ($membership): void {
            GymMember::lockForUpdate()->where('user_id', $membership->user_id)->sole();
            $current = Membership::with('payment')->findOrFail($membership->id);

            if ($current->cancelled_at !== null) {
                throw new BusinessRuleException('La membresía ya está anulada');
            }

            $current->update(['cancelled_at' => now()]);
            $current->payment?->update(['voided_at' => now()]);
        });

        $this->releaseUncoveredReservations->handle($membership->user_id);
    }
}
