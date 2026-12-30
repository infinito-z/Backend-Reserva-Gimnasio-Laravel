<?php

declare(strict_types=1);

namespace App\Enums;

/** Rol de una persona dentro de un gimnasio. Puede ser distinto en cada uno. */
enum GymRole: string
{
    case Member = 'member';
    case Instructor = 'instructor';
    case Reception = 'reception';
    case Admin = 'admin';

    /** Atiende a otras personas: reserva por ellas y suspende socios. */
    public function isFrontDesk(): bool
    {
        return $this === self::Reception || $this === self::Admin;
    }
}
