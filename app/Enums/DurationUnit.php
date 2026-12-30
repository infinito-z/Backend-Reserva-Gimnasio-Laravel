<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum DurationUnit: string implements HasLabel
{
    case Day = 'DAY';
    case Month = 'MONTH';

    public function getLabel(): string
    {
        return match ($this) {
            self::Day => 'Días',
            self::Month => 'Meses',
        };
    }

    /** "1 mes", "15 días". */
    public function describe(int $count): string
    {
        return $count.' '.match ($this) {
            self::Day => $count === 1 ? 'día' : 'días',
            self::Month => $count === 1 ? 'mes' : 'meses',
        };
    }
}
