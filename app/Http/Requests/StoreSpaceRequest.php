<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\SpaceType;
use App\Models\Space;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSpaceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Space::class) ?? false;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'name' => ['bail', 'required', 'string', 'max:100'],
            'description' => ['bail', 'nullable', 'string', 'max:500'],
            'capacity' => ['bail', 'required', 'integer', 'min:1', 'max:100'],
            'type' => ['bail', 'required', 'integer', Rule::enum(SpaceType::class)],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'El nombre del espacio es requerido',
            'name.string' => 'El nombre debe ser un texto',
            'name.max' => 'El nombre no puede exceder 100 caracteres',
            'description.string' => 'La descripción debe ser un texto',
            'description.max' => 'La descripción no puede exceder 500 caracteres',
            'capacity.required' => 'La capacidad es requerida',
            'capacity.integer' => 'La capacidad debe ser un número entero',
            'capacity.min' => 'La capacidad debe ser mayor a cero',
            'capacity.max' => 'La capacidad no puede exceder 100 personas',
            'type.*' => 'El tipo de espacio no es válido',
        ];
    }
}
