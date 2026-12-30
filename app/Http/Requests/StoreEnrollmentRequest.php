<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreEnrollmentRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return ['userId' => ['bail', 'nullable', 'uuid']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['userId.uuid' => 'El ID del usuario no es válido'];
    }
}
