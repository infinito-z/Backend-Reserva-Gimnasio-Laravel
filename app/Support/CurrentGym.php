<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Gym;
use Closure;
use LogicException;

/**
 * Gimnasio sobre el que trabaja la petición, comando o tarea en curso.
 *
 * Los datos de cada gimnasio se filtran con este valor. Si falta, falla a propósito:
 * es preferible un error a mostrar datos de otro gimnasio.
 */
class CurrentGym
{
    private ?Gym $gym = null;

    public function set(Gym $gym): void
    {
        $this->gym = $gym;
    }

    public function get(): Gym
    {
        return $this->gym ?? throw new LogicException('No hay un gimnasio actual definido.');
    }

    public function id(): string
    {
        return $this->get()->id;
    }

    /**
     * Ejecuta algo en nombre de un gimnasio y luego restaura el anterior.
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function run(Gym $gym, Closure $callback): mixed
    {
        $previous = $this->gym;
        $this->gym = $gym;

        try {
            return $callback();
        } finally {
            $this->gym = $previous;
        }
    }
}
