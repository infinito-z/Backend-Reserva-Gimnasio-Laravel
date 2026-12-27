<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\SpaceType;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AvailableSpacesRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'startDateTime' => ['bail', 'required', 'date'],
            'endDateTime' => ['bail', 'required', 'date'],
            'type' => ['bail', 'nullable', 'integer', Rule::enum(SpaceType::class)],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'startDateTime.*' => 'La fecha de inicio no es válida',
            'endDateTime.*' => 'La fecha de fin no es válida',
            'type.*' => 'El tipo de espacio no es válido',
        ];
    }

    public function startsAt(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->string('startDateTime')->toString())->utc();
    }

    public function endsAt(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->string('endDateTime')->toString())->utc();
    }

    public function type(): ?SpaceType
    {
        return $this->filled('type') ? SpaceType::from($this->integer('type')) : null;
    }
}
