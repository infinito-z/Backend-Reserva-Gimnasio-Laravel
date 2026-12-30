<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\GymRole;
use App\Http\Requests\Concerns\NormalizesEmail;
use App\Models\Invitation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInvitationRequest extends FormRequest
{
    use NormalizesEmail;

    public function authorize(): bool
    {
        return $this->user()?->can('create', Invitation::class) ?? false;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'email' => ['bail', 'required', 'string', 'email', 'max:255'],
            // Los socios no se invitan: se unen solos.
            'role' => ['bail', 'required', 'string', Rule::enum(GymRole::class)->except(GymRole::Member)],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'email.required' => 'El correo es requerido',
            'email.*' => 'El correo no es válido',
            'role.*' => 'El rol debe ser instructor, reception o admin',
        ];
    }

    public function role(): GymRole
    {
        return GymRole::from($this->string('role')->toString());
    }
}
