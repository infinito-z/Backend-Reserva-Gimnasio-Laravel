<?php

declare(strict_types=1);

namespace App\Support;

use InvalidArgumentException;

/** Soles en céntimos enteros. Nunca pasa por decimales flotantes. */
final class Money
{
    /** Lo que se puede escribir: "120", "120.5" o "120,50". */
    public const PATTERN = '/^(\d{1,6})(?:[.,](\d{1,2}))?$/';

    public static function parse(string $soles): int
    {
        if (preg_match(self::PATTERN, trim($soles), $parts) !== 1) {
            throw new InvalidArgumentException("Monto no válido: {$soles}");
        }

        return (int) $parts[1] * 100 + (int) str_pad($parts[2] ?? '', 2, '0');
    }

    /** "1250.00", para un campo de formulario. */
    public static function toInput(int $cents): string
    {
        return sprintf('%d.%02d', intdiv($cents, 100), $cents % 100);
    }

    /** "S/ 1,250.00". */
    public static function format(int $cents): string
    {
        return sprintf('S/ %s.%02d', number_format(intdiv($cents, 100)), $cents % 100);
    }
}
