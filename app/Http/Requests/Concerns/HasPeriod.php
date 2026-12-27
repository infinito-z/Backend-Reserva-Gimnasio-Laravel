<?php

declare(strict_types=1);

namespace App\Http\Requests\Concerns;

use Carbon\CarbonImmutable;

/**
 * Lee startDateTime y endDateTime, ya validados, y los convierte a UTC.
 */
trait HasPeriod
{
    public function startsAt(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->string('startDateTime')->toString())->utc();
    }

    public function endsAt(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->string('endDateTime')->toString())->utc();
    }
}
