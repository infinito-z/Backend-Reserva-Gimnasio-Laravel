<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\CancelBooking;
use App\Actions\CreateBooking;
use App\Http\Requests\StoreBookingRequest;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Support\CurrentGym;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class BookingController extends Controller
{
    public function store(StoreBookingRequest $request, CreateBooking $createBooking, CurrentGym $currentGym): JsonResponse
    {
        $booking = $createBooking->handle(
            spaceId: $request->string('spaceId')->toString(),
            userId: $request->string('userId')->toString(),
            startsAt: $request->startsAt(),
            endsAt: $request->endsAt(),
            notes: $request->notes(),
        );

        return BookingResource::make($booking)
            ->response()
            ->setStatusCode(201)
            ->header('Location', url("/api/gyms/{$currentGym->get()->slug}/bookings/{$booking->id}"));
    }

    public function show(Booking $booking): BookingResource
    {
        return BookingResource::make($booking->load('space'));
    }

    /** Reservas de un usuario, de la más reciente a la más antigua. */
    public function forUser(string $userId): AnonymousResourceCollection
    {
        return BookingResource::collection(
            Booking::with('space')->where('user_id', $userId)->orderByDesc('starts_at')->get(),
        );
    }

    /** No borra la reserva: la marca como cancelada. */
    public function destroy(Booking $booking, CancelBooking $cancelBooking): Response
    {
        $cancelBooking->handle($booking);

        return response()->noContent();
    }
}
