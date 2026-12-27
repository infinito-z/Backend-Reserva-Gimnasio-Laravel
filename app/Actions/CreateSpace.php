<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\SpaceType;
use App\Exceptions\BusinessRuleException;
use App\Models\Space;
use Illuminate\Database\UniqueConstraintViolationException;

class CreateSpace
{
    public function handle(string $name, string $description, int $capacity, SpaceType $type): Space
    {
        // El índice único decide, así dos peticiones simultáneas no crean duplicados.
        try {
            return Space::create(compact('name', 'description', 'capacity', 'type'));
        } catch (UniqueConstraintViolationException) {
            throw new BusinessRuleException('Ya existe un espacio con ese nombre');
        }
    }
}
