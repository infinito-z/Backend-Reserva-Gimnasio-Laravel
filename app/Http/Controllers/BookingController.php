<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\CancelBooking;
use App\Actions\CreateBooking;
use App\Http\Requests\StoreBookingRequest;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Models\User;
use App\Support\CurrentGym;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class BookingController extends Controller
{
    /** Sin userId, la reserva es para quien la pide. */
    public function store(StoreBookingRequest $request, #[CurrentUser] User $user, CreateBooking $createBooking, CurrentGym $currentGym): JsonResponse
    {
        $userId = $request->filled('userId') ? $request->string('userId')->lower()->toString() : $user->id;
        Gate::authorize('manageFor', [Booking::class, $userId]);

        $booking = $createBooking->handle(
            spaceId: $request->string('spaceId')->toString(),
            userId: $userId,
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
        Gate::authorize('view', $booking);

        return BookingResource::make($booking->load('space'));
    }

    public function mine(#[CurrentUser] User $user): AnonymousResourceCollection
    {
        return $this->bookingsOf($user->id);
    }

    public function forUser(string $userId): AnonymousResourceCollection
    {
        Gate::authorize('manageFor', [Booking::class, Str::lower($userId)]);

        return $this->bookingsOf($userId);
    }

    /** No borra la reserva: la marca como cancelada. */
    public function destroy(Booking $booking, CancelBooking $cancelBooking): Response
    {
        Gate::authorize('cancel', $booking);
        $cancelBooking->handle($booking);

        return response()->noContent();
    }

    /** De la más reciente a la más antigua. */
    private function bookingsOf(string $userId): AnonymousResourceCollection
    {
        return BookingResource::collection(
            Booking::with('space')->where('user_id', $userId)->orderByDesc('starts_at')->get(),
        );
    }
}
