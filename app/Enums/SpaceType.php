<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * El frontend envía el valor numérico y recibe el nombre del caso.
 */
enum SpaceType: int implements HasLabel
{
    case Desk = 1;
    case MeetingRoom = 2;
    case GymArea = 3;
    case TrainingZone = 4;
    case PrivateOffice = 5;
    case Locker = 6;

    public function getLabel(): string
    {
        return match ($this) {
            self::Desk => 'Escritorio',
            self::MeetingRoom => 'Sala de reuniones',
            self::GymArea => 'Área de gimnasio',
            self::TrainingZone => 'Zona de entrenamiento',
            self::PrivateOffice => 'Oficina privada',
            self::Locker => 'Casillero',
        };
    }
}
