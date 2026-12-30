<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\GymMember;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Un gimnasio visto por quien pertenece a él.
 *
 * @mixin GymMember
 */
class MembershipResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'slug' => $this->gym->slug,
            'name' => $this->gym->name,
            'role' => $this->role,
            'suspended' => $this->isSuspended(),
        ];
    }
}
