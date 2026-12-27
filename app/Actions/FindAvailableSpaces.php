<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\SpaceType;
use App\Exceptions\BusinessRuleException;
use App\Models\Space;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

class FindAvailableSpaces
{
    /** @return Collection<int, Space> */
    public function handle(CarbonImmutable $startsAt, CarbonImmutable $endsAt, ?SpaceType $type = null): Collection
    {
        if ($startsAt >= $endsAt) {
            throw new BusinessRuleException('La fecha de inicio debe ser anterior a la fecha de fin');
        }

        if ($startsAt->isPast()) {
            throw new BusinessRuleException('La fecha de inicio debe ser en el futuro');
        }

        return Space::active()
            ->when($type, fn ($query) => $query->where('type', $type))
            ->whereDoesntHave('bookings', fn ($query) => $query->occupying($startsAt, $endsAt))
            ->orderBy('name')
            ->get();
    }
}
