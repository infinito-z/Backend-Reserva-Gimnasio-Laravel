<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use Carbon\CarbonImmutable;

beforeEach(fn () => useGym());

it('detecta solo las reservas que se cruzan con el período', function (string $start, string $end, bool $overlaps) {
    Booking::factory()->create(['starts_at' => '2027-03-01 14:00', 'ends_at' => '2027-03-01 15:00']);

    $query = Booking::occupying(CarbonImmutable::parse("2027-03-01 {$start}"), CarbonImmutable::parse("2027-03-01 {$end}"));

    expect($query->exists())->toBe($overlaps);
})->with([
    'mismo período' => ['14:00', '15:00', true],
    'cruza el inicio' => ['13:30', '14:30', true],
    'cruza el final' => ['14:30', '15:30', true],
    'dentro' => ['14:15', '14:45', true],
    'lo contiene' => ['13:00', '16:00', true],
    'justo antes' => ['13:00', '14:00', false],
    'justo después' => ['15:00', '16:00', false],
]);

it('solo ocupan el espacio las reservas vigentes', function (BookingStatus $status, bool $occupies) {
    $booking = Booking::factory()->create(['status' => $status]);

    expect(Booking::occupying($booking->starts_at, $booking->ends_at)->exists())->toBe($occupies);
})->with([
    [BookingStatus::Pending, true],
    [BookingStatus::Confirmed, true],
    [BookingStatus::InProgress, true],
    [BookingStatus::Completed, false],
    [BookingStatus::Cancelled, false],
]);
