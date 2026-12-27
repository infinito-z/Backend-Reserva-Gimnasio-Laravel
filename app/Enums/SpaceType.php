<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * El frontend envía el valor numérico y recibe el nombre del caso.
 */
enum SpaceType: int
{
    case Desk = 1;
    case MeetingRoom = 2;
    case GymArea = 3;
    case TrainingZone = 4;
    case PrivateOffice = 5;
    case Locker = 6;
}
