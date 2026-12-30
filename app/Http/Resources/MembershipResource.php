<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Membership;
use App\Support\CurrentGym;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Requiere el plan y los congelamientos cargados.
 *
 * @mixin Membership
 */
class MembershipResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $today = app(CurrentGym::class)->today();
        $freeze = $this->pendingFreeze($today);

        return [
            'id' => $this->id,
            'planName' => $this->plan->name,
            'status' => $this->status($today),
            'startsOn' => $this->starts_on,
            'endsOn' => $this->ends_on,
            'weeklyLimit' => $this->weekly_limit,
            'freeze' => $freeze === null ? null : ['startsOn' => $freeze->starts_on, 'endsOn' => $freeze->ends_on],
        ];
    }
}
