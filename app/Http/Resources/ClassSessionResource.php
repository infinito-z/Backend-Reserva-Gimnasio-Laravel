<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\ClassSession;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Requiere classType, space, instructor y withEnrollmentCounts().
 *
 * @mixin ClassSession
 */
class ClassSessionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->classType->name,
            'description' => $this->classType->description,
            'difficulty' => $this->classType->difficulty,
            'instructorName' => $this->instructor->name,
            'spaceId' => $this->space_id,
            'spaceName' => $this->space->name,
            'startDateTime' => $this->starts_at,
            'endDateTime' => $this->ends_at,
            'capacity' => $this->capacity,
            'confirmedCount' => (int) $this->getAttribute('confirmed_count'),
            'waitlistedCount' => (int) $this->getAttribute('waitlisted_count'),
            'status' => $this->status,
        ];
    }
}
