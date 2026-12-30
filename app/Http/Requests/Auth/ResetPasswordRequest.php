<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use App\Http\Requests\Concerns\HasNewPassword;
use App\Http\Requests\Concerns\NormalizesEmail;
use Illuminate\Foundation\Http\FormRequest;

class ResetPasswordRequest extends FormRequest
{
    use HasNewPassword, NormalizesEmail;

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'token' => ['bail', 'required', 'string'],
            'email' => ['bail', 'required', 'string'],
            ...$this->passwordRules(),
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'token.*' => 'Falta el código del enlace',
            'email.*' => 'El correo es requerido',
            ...$this->passwordMessages(),
        ];
    }
}
