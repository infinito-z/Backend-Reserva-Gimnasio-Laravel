<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use App\Http\Requests\Concerns\NormalizesEmail;
use Illuminate\Foundation\Http\FormRequest;

class ForgotPasswordRequest extends FormRequest
{
    use NormalizesEmail;

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['email' => ['bail', 'required', 'string', 'email']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'email.required' => 'El correo es requerido',
            'email.*' => 'El correo no es válido',
        ];
    }
}
