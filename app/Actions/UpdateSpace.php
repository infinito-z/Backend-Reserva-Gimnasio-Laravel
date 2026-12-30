<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\SpaceType;
use App\Exceptions\BusinessRuleException;
use App\Models\Space;
use Illuminate\Database\UniqueConstraintViolationException;

class UpdateSpace
{
    public function handle(Space $space, string $name, string $description, int $capacity, SpaceType $type): Space
    {
        try {
            $space->update(compact('name', 'description', 'capacity', 'type'));
        } catch (UniqueConstraintViolationException) {
            throw new BusinessRuleException('Ya existe un espacio con ese nombre');
        }

        return $space;
    }
}
