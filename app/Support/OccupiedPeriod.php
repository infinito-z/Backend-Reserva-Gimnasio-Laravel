<?php

declare(strict_types=1);

namespace App\Support;

use Carbon\CarbonImmutable;

/** Tramo en que un espacio no está libre, sea por una reserva o por una clase. */
final readonly class OccupiedPeriod
{
    public function __construct(
        public string $spaceId,
        public CarbonImmutable $startsAt,
        public CarbonImmutable $endsAt,
    ) {}
}
