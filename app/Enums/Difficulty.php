<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum Difficulty: string implements HasLabel
{
    case Beginner = 'BEGINNER';
    case Intermediate = 'INTERMEDIATE';
    case Advanced = 'ADVANCED';

    public function getLabel(): string
    {
        return match ($this) {
            self::Beginner => 'Principiante',
            self::Intermediate => 'Intermedio',
            self::Advanced => 'Avanzado',
        };
    }
}
