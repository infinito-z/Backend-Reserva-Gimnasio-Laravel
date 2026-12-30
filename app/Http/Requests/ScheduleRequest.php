<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/** Fechas del gimnasio, ambas inclusive. */
class ScheduleRequest extends FormRequest
{
    private const MAX_DAYS = 31;

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'from' => ['bail', 'required', 'date_format:Y-m-d'],
            'to' => ['bail', 'required', 'date_format:Y-m-d'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'from.*' => 'La fecha inicial debe tener el formato AAAA-MM-DD',
            'to.*' => 'La fecha final debe tener el formato AAAA-MM-DD',
        ];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $days = $this->startsAt('UTC')->diffInDays($this->endsAt('UTC'));

                if ($days < 1) {
                    $validator->errors()->add('to', 'La fecha final no puede ser anterior a la inicial');
                }

                if ($days > self::MAX_DAYS) {
                    $validator->errors()->add('to', 'El período no puede superar 31 días');
                }
            },
        ];
    }

    /** Medianoche del primer día. */
    public function startsAt(string $timezone): CarbonImmutable
    {
        return CarbonImmutable::parse($this->string('from')->toString(), $timezone)->utc();
    }

    /** Medianoche posterior al último día. */
    public function endsAt(string $timezone): CarbonImmutable
    {
        return CarbonImmutable::parse($this->string('to')->toString(), $timezone)->addDay()->utc();
    }
}
