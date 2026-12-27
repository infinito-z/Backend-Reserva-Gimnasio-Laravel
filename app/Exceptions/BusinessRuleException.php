<?php

declare(strict_types=1);

namespace App\Exceptions;

use DomainException;
use Illuminate\Http\JsonResponse;

/**
 * Una regla de negocio impide la operación. El mensaje se muestra al usuario.
 */
class BusinessRuleException extends DomainException
{
    public function render(): JsonResponse
    {
        return response()->json(['message' => $this->getMessage()], 400);
    }

    /** Es un resultado esperado: no se registra como error. */
    public function report(): bool
    {
        return true;
    }
}
