<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Membership;
use Carbon\CarbonImmutable;

/**
 * Cambia el vencimiento y arrastra las renovaciones ya pagadas: siguen pegadas, sin cruzarse ni dejar huecos.
 *
 * Llamar con la persona ya bloqueada.
 */
class MoveMembershipEnd
{
    public function handle(Membership $membership, int $days): void
    {
        $following = Membership::notCancelled()
            ->where('user_id', $membership->user_id)
            ->where('starts_on', '>', $membership->ends_on)
            ->orderBy('starts_on')
            ->get();

        $oldEnd = $membership->ends_on;
        $newEnd = self::shift($oldEnd, $days);
        $membership->update(['ends_on' => $newEnd]);

        foreach ($following as $next) {
            $wasContiguous = $next->starts_on === self::shift($oldEnd, 1);

            // Hay un hueco suficiente: esta y las siguientes no se mueven.
            if (! $wasContiguous && $next->starts_on > $newEnd) {
                return;
            }

            $start = self::shift($newEnd, 1);
            $shift = (int) CarbonImmutable::parse($next->starts_on)->diffInDays(CarbonImmutable::parse($start));
            $oldEnd = $next->ends_on;
            $newEnd = self::shift($oldEnd, $shift);
            $next->update(['starts_on' => $start, 'ends_on' => $newEnd]);
        }
    }

    private static function shift(string $date, int $days): string
    {
        return CarbonImmutable::parse($date)->addDays($days)->toDateString();
    }
}
