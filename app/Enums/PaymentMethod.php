<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum PaymentMethod: string implements HasLabel
{
    case Cash = 'CASH';
    case Yape = 'YAPE';
    case Plin = 'PLIN';
    case Transfer = 'TRANSFER';

    public function getLabel(): string
    {
        return match ($this) {
            self::Cash => 'Efectivo',
            self::Yape => 'Yape',
            self::Plin => 'Plin',
            self::Transfer => 'Transferencia',
        };
    }

    public function hasOperationNumber(): bool
    {
        return $this !== self::Cash;
    }
}
