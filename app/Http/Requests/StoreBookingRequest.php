<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Requests\Concerns\HasPeriod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreBookingRequest extends FormRequest
{
    use HasPeriod;

    private const MIN_MINUTES = 30;

    private const MAX_MINUTES = 8 * 60;

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'spaceId' => ['bail', 'required', 'uuid'],
            'userId' => ['bail', 'required', 'uuid'],
            'startDateTime' => ['bail', 'required', 'date', 'after:now'],
            'endDateTime' => ['bail', 'required', 'date', 'after:startDateTime'],
            'notes' => ['bail', 'nullable', 'string', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'spaceId.required' => 'El ID del espacio es requerido',
            'spaceId.uuid' => 'El ID del espacio no es válido',
            'userId.required' => 'El ID del usuario es requerido',
            'userId.uuid' => 'El ID del usuario no es válido',
            'startDateTime.required' => 'La fecha de inicio es requerida',
            'startDateTime.date' => 'La fecha de inicio no es válida',
            'startDateTime.after' => 'La fecha de inicio debe ser en el futuro',
            'endDateTime.required' => 'La fecha de fin es requerida',
            'endDateTime.date' => 'La fecha de fin no es válida',
            'endDateTime.after' => 'La fecha de fin debe ser posterior a la fecha de inicio',
            'notes.string' => 'Las notas deben ser un texto',
            'notes.max' => 'Las notas no pueden exceder 500 caracteres',
        ];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['startDateTime', 'endDateTime'])) {
                    return;
                }

                $minutes = $this->startsAt()->diffInMinutes($this->endsAt());

                if ($minutes < self::MIN_MINUTES) {
                    $validator->errors()->add('endDateTime', 'La duración mínima de una reserva es de 30 minutos');
                }

                if ($minutes > self::MAX_MINUTES) {
                    $validator->errors()->add('endDateTime', 'La duración máxima de una reserva es de 8 horas');
                }
            },
        ];
    }

    public function notes(): ?string
    {
        return $this->filled('notes') ? $this->string('notes')->toString() : null;
    }
}
