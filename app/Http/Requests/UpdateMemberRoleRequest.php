<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\GymRole;
use App\Models\GymMember;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMemberRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('changeRole', GymMember::class) ?? false;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return ['role' => ['bail', 'required', 'string', Rule::enum(GymRole::class)]];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['role.*' => 'El rol no es válido'];
    }

    public function role(): GymRole
    {
        return GymRole::from($this->string('role')->toString());
    }
}
