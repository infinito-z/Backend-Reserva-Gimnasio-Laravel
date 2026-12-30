<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\GymRole;
use App\Models\Gym;
use App\Models\GymMember;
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

    private ?GymMember $member = null;

    public function set(Gym $gym): void
    {
        $this->gym = $gym;
        $this->member = null;
    }

    /** Persona que hace la petición, dentro del gimnasio actual. */
    public function setMember(GymMember $member): void
    {
        $this->member = $member;
    }

    public function role(): GymRole
    {
        return $this->member->role ?? throw new LogicException('No hay una persona definida en el gimnasio actual.');
    }

    public function get(): Gym
    {
        return $this->gym ?? throw new LogicException('No hay un gimnasio actual definido.');
    }

    /** Fecha de hoy en el gimnasio, AAAA-MM-DD. */
    public function today(): string
    {
        return now($this->get()->timezone)->toDateString();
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
        [$previousGym, $previousMember] = [$this->gym, $this->member];
        $this->set($gym);

        try {
            return $callback();
        } finally {
            [$this->gym, $this->member] = [$previousGym, $previousMember];
        }
    }
}
