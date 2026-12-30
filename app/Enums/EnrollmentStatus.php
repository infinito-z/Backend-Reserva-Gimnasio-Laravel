<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum EnrollmentStatus: string implements HasColor, HasLabel
{
    case Confirmed = 'CONFIRMED';
    case Waitlisted = 'WAITLISTED';
    case Cancelled = 'CANCELLED';

    public function getLabel(): string
    {
        return match ($this) {
            self::Confirmed => 'Con cupo',
            self::Waitlisted => 'En espera',
            self::Cancelled => 'Cancelada',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Confirmed => 'success',
            self::Waitlisted => 'warning',
            self::Cancelled => 'gray',
        };
    }
}
