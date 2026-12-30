<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/** Rol de una persona dentro de un gimnasio. Puede ser distinto en cada uno. */
enum GymRole: string implements HasColor, HasLabel
{
    case Member = 'member';
    case Instructor = 'instructor';
    case Reception = 'reception';
    case Admin = 'admin';

    public function getLabel(): string
    {
        return match ($this) {
            self::Member => 'Socio',
            self::Instructor => 'Instructor',
            self::Reception => 'Recepción',
            self::Admin => 'Administrador',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Member => 'gray',
            self::Instructor => 'info',
            self::Reception => 'warning',
            self::Admin => 'success',
        };
    }

    /** Atiende a otras personas: reserva por ellas y suspende socios. */
    public function isFrontDesk(): bool
    {
        return $this === self::Reception || $this === self::Admin;
    }
}
