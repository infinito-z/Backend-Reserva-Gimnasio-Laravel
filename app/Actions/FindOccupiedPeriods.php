<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Booking;
use App\Models\ClassSchedule;
use App\Models\ClassSession;
use App\Support\CurrentGym;
use App\Support\OccupiedPeriod;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Única respuesta a "¿está libre este espacio?": reúne reservas, clases y fechas futuras de los horarios semanales.
 *
 * Para decidir según el resultado, primero hay que bloquear el espacio.
 */
class FindOccupiedPeriods
{
    public function __construct(private readonly CurrentGym $currentGym) {}

    /** @return Collection<int, OccupiedPeriod> */
    public function handle(CarbonImmutable $startsAt, CarbonImmutable $endsAt, ?string $spaceId = null): Collection
    {
        $bookings = Booking::occupying($startsAt, $endsAt)->when($spaceId, fn (Builder $query) => $query->where('space_id', $spaceId))->get()->toBase()
            ->map(fn (Booking $booking): OccupiedPeriod => new OccupiedPeriod($booking->space_id, $booking->starts_at, $booking->ends_at));
        $sessions = ClassSession::occupying($startsAt, $endsAt)->when($spaceId, fn (Builder $query) => $query->where('space_id', $spaceId))->get()->toBase()
            ->map(fn (ClassSession $session): OccupiedPeriod => new OccupiedPeriod($session->space_id, $session->starts_at, $session->ends_at));

        return $bookings
            ->concat($sessions)
            ->concat($this->notYetGenerated($startsAt, $endsAt, $spaceId))
            ->values();
    }

    /**
     * Clases que tocan según el horario semanal y aún no tienen sesión. Sin ellas, alguien podría reservar
     * con dos meses de anticipación el lugar de una clase. Una sesión cancelada sí deja libre el espacio.
     *
     * @return Collection<int, OccupiedPeriod>
     */
    private function notYetGenerated(CarbonImmutable $startsAt, CarbonImmutable $endsAt, ?string $spaceId): Collection
    {
        $timezone = $this->currentGym->get()->timezone;
        // Desde el día anterior: una clase de noche puede terminar pasada la medianoche.
        $firstDate = $startsAt->setTimezone($timezone)->subDay();
        $lastDate = $endsAt->setTimezone($timezone);

        $schedules = ClassSchedule::active()
            ->when($spaceId, fn (Builder $query) => $query->where('space_id', $spaceId))
            ->with(['sessions' => fn ($query) => $query->whereBetween('local_date', [$firstDate->toDateString(), $lastDate->toDateString()])])
            ->get();

        return $schedules->toBase()->flatMap(fn (ClassSchedule $schedule) => collect($schedule->occurrencesBetween($firstDate, $lastDate, $timezone))
            ->except($schedule->sessions->pluck('local_date')->all())
            ->map(fn (CarbonImmutable $start) => new OccupiedPeriod($schedule->space_id, $start, $start->addMinutes($schedule->duration_minutes)))
            ->filter(fn (OccupiedPeriod $period) => $period->startsAt->isFuture() && $period->startsAt < $endsAt && $period->endsAt > $startsAt)
            ->values());
    }
}
