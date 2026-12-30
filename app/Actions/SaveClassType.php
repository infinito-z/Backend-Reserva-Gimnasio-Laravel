<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\Difficulty;
use App\Exceptions\BusinessRuleException;
use App\Models\ClassType;
use Illuminate\Database\UniqueConstraintViolationException;

/** Crea o edita. Una duración nueva solo vale para los horarios que se creen después. */
class SaveClassType
{
    public function handle(ClassType $classType, string $name, string $description, int $durationMinutes, Difficulty $difficulty): ClassType
    {
        try {
            $classType->fill([
                'name' => $name,
                'description' => $description,
                'duration_minutes' => $durationMinutes,
                'difficulty' => $difficulty,
            ])->save();
        } catch (UniqueConstraintViolationException) {
            throw new BusinessRuleException('Ya existe un tipo de clase con ese nombre');
        }

        return $classType;
    }
}
