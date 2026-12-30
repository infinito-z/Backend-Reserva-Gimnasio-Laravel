<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Gym;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Datos públicos: se muestran a cualquiera, sin sesión.
 *
 * @mixin Gym
 */
class GymResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'slug' => $this->slug,
            'name' => $this->name,
            'timezone' => $this->timezone,
        ];
    }
}
