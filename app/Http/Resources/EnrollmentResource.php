<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Enrollment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Requiere withWaitlistPosition().
 *
 * @mixin Enrollment
 */
class EnrollmentResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'sessionId' => $this->class_session_id,
            'userId' => $this->user_id,
            'status' => $this->status,
            'waitlistPosition' => $this->waitlistPosition(),
            'session' => ClassSessionResource::make($this->whenLoaded('session')),
        ];
    }
}
