<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Booking */
class BookingResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'spaceId' => $this->space_id,
            'spaceName' => $this->space?->name,
            'userId' => $this->user_id,
            'startDateTime' => $this->starts_at,
            'endDateTime' => $this->ends_at,
            'status' => $this->status,
            'notes' => $this->notes,
            'createdAt' => $this->created_at,
        ];
    }
}
