<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\GymMember;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Una persona vista por el personal del gimnasio.
 *
 * @mixin GymMember
 */
class MemberResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'userId' => $this->user_id,
            'name' => $this->user->name,
            'email' => $this->user->email,
            'role' => $this->role,
            'suspended' => $this->isSuspended(),
            'joinedAt' => $this->created_at,
        ];
    }
}
