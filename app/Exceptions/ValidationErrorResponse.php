<?php

declare(strict_types=1);

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

/**
 * El frontend espera un 400 con una lista de {field, message},
 * no el 422 con un objeto que Laravel devuelve por defecto.
 */
class ValidationErrorResponse
{
    public static function from(ValidationException $exception): JsonResponse
    {
        $errors = [];

        foreach ($exception->errors() as $field => $messages) {
            foreach ($messages as $message) {
                $errors[] = ['field' => ucfirst($field), 'message' => $message];
            }
        }

        return response()->json(['errors' => $errors], 400);
    }
}
