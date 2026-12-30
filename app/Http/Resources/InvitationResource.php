<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Invitation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Invitation */
class InvitationResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'gym' => GymResource::make($this->gym),
            'email' => $this->email,
            'role' => $this->role,
            'expiresAt' => $this->expires_at,
        ];
    }
}
