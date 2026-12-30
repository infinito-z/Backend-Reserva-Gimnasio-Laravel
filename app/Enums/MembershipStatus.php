<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/** No se guarda: depende de la fecha. */
enum MembershipStatus: string implements HasColor, HasLabel
{
    case Upcoming = 'UPCOMING';
    case Active = 'ACTIVE';
    case Frozen = 'FROZEN';
    case Expired = 'EXPIRED';
    case Cancelled = 'CANCELLED';

    public function getLabel(): string
    {
        return match ($this) {
            self::Upcoming => 'Por empezar',
            self::Active => 'Vigente',
            self::Frozen => 'Congelada',
            self::Expired => 'Vencida',
            self::Cancelled => 'Anulada',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Upcoming, self::Frozen => 'info',
            self::Active => 'success',
            self::Expired => 'danger',
            self::Cancelled => 'gray',
        };
    }
}
