<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * La propia cuenta, con sus gimnasios activos. No usar para mostrar a otras personas.
 *
 * @mixin User
 */
class UserResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $memberships = $this->memberships()
            ->with('gym')
            ->whereRelation('gym', 'is_active', true)
            ->get()
            ->sortBy('gym.name')
            ->values();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'emailVerified' => $this->email_verified_at !== null,
            'gyms' => MembershipResource::collection($memberships),
        ];
    }
}
