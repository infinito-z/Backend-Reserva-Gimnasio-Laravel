<?php

declare(strict_types=1);

namespace App\Filament;

use App\Exceptions\BusinessRuleException;
use Closure;
use Filament\Notifications\Notification;
use Filament\Support\Exceptions\Halt;

trait RunsBusinessActions
{
    /**
     * Ejecuta una acción de negocio. Si una regla la impide, muestra el motivo y deja abierto el formulario.
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    protected static function attempt(Closure $callback): mixed
    {
        try {
            return $callback();
        } catch (BusinessRuleException $exception) {
            Notification::make()->danger()->title($exception->getMessage())->send();

            throw new Halt;
        }
    }
}
