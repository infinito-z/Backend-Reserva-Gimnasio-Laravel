<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\SpaceType;
use App\Exceptions\BusinessRuleException;
use App\Models\Space;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class UpdateSpace
{
    public function handle(Space $space, string $name, string $description, int $capacity, SpaceType $type): Space
    {
        try {
            return DB::transaction(function () use ($space, $name, $description, $capacity, $type): Space {
                // El mismo bloqueo que al crear un horario, que revisa los cupos contra esta capacidad.
                Space::lockForUpdate()->findOrFail($space->id);
                $largestClass = (int) $space->classSchedules()->active()->max('capacity');

                if ($capacity < $largestClass) {
                    throw new BusinessRuleException("El espacio tiene una clase con {$largestClass} cupos. Su capacidad no puede ser menor");
                }

                $space->update(compact('name', 'description', 'capacity', 'type'));

                return $space;
            });
        } catch (UniqueConstraintViolationException) {
            throw new BusinessRuleException('Ya existe un espacio con ese nombre');
        }
    }
}
