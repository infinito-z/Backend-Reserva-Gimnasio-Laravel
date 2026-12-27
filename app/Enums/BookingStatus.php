<?php

declare(strict_types=1);

namespace App\Enums;

enum BookingStatus: string
{
    case Pending = 'PENDING';
    case Confirmed = 'CONFIRMED';
    case InProgress = 'IN_PROGRESS';
    case Completed = 'COMPLETED';
    case Cancelled = 'CANCELLED';

    /**
     * Estados que mantienen ocupado el espacio.
     *
     * @return list<self>
     */
    public static function occupying(): array
    {
        return [self::Pending, self::Confirmed, self::InProgress];
    }
}
