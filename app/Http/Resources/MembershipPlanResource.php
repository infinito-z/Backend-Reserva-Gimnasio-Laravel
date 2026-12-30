<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\MembershipPlan;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin MembershipPlan */
class MembershipPlanResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'priceCents' => $this->price_cents,
            'durationCount' => $this->duration_count,
            'durationUnit' => $this->duration_unit,
            'weeklyLimit' => $this->weekly_limit,
        ];
    }
}
