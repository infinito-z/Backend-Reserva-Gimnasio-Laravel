<?php

declare(strict_types=1);

namespace App\Filament\Gym\Resources\Bookings;

use App\Actions\CreateBooking;
use App\Filament\RunsBusinessActions;
use App\Models\Booking;
use Carbon\CarbonImmutable;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageBookings extends ManageRecords
{
    use RunsBusinessActions;

    protected static string $resource = BookingResource::class;

    protected static ?string $title = 'Reservas';

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Reservar')
                ->modalHeading('Nueva reserva')
                ->modalSubmitActionLabel('Reservar')
                ->createAnother(false)
                ->successNotificationTitle('Reserva creada')
                ->using(function (array $data, CreateBooking $createBooking): Booking {
                    $startsAt = CarbonImmutable::parse($data['starts_at']);

                    return self::attempt(fn (): Booking => $createBooking->handle(
                        spaceId: $data['space_id'],
                        userId: $data['user_id'],
                        startsAt: $startsAt,
                        endsAt: $startsAt->addMinutes((int) $data['minutes']),
                        notes: $data['notes'] ?? null,
                    ));
                }),
        ];
    }
}
