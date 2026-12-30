<?php

declare(strict_types=1);

namespace App\Http\Requests\Concerns;

use Illuminate\Support\Str;

/** Los correos se guardan y comparan en minúsculas. */
trait NormalizesEmail
{
    protected function prepareForValidation(): void
    {
        if (is_string($email = $this->input('email'))) {
            $this->merge(['email' => Str::lower(trim($email))]);
        }
    }

    public function email(): string
    {
        return $this->string('email')->toString();
    }
}
