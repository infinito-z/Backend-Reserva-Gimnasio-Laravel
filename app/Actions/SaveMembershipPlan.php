<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\DurationUnit;
use App\Exceptions\BusinessRuleException;
use App\Models\MembershipPlan;
use Illuminate\Database\UniqueConstraintViolationException;

/** Crea o edita. Los cambios solo valen para las membresías que se registren después. */
class SaveMembershipPlan
{
    public function handle(MembershipPlan $plan, string $name, int $priceCents, int $durationCount, DurationUnit $durationUnit, ?int $weeklyLimit): MembershipPlan
    {
        try {
            $plan->fill([
                'name' => $name,
                'price_cents' => $priceCents,
                'duration_count' => $durationCount,
                'duration_unit' => $durationUnit,
                'weekly_limit' => $weeklyLimit,
            ])->save();
        } catch (UniqueConstraintViolationException) {
            throw new BusinessRuleException('Ya existe un plan con ese nombre');
        }

        return $plan;
    }
}
