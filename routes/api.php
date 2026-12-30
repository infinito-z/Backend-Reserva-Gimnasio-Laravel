<?php

use App\Http\Controllers\BookingController;
use App\Http\Controllers\GymController;
use App\Http\Controllers\SpaceController;
use App\Http\Middleware\SetCurrentGym;
use App\Models\Gym;
use Illuminate\Support\Facades\Route;

Route::prefix('gyms/{gym}')->where(['gym' => Gym::SLUG_PATTERN])->middleware(SetCurrentGym::class)->group(function (): void {
    Route::get('/', [GymController::class, 'show']);
});

// El frontend usa la inicial mayúscula y Laravel distingue mayúsculas: se aceptan ambas.
foreach (['spaces', 'Spaces'] as $prefix) {
    Route::controller(SpaceController::class)->prefix($prefix)->group(function (): void {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::get('/available', 'available');
        Route::get('/{space}', 'show')->whereUuid('space');
        Route::delete('/{space}', 'destroy')->whereUuid('space');
    });
}

foreach (['bookings', 'Bookings'] as $prefix) {
    Route::controller(BookingController::class)->prefix($prefix)->group(function (): void {
        Route::post('/', 'store');
        Route::get('/user/{userId}', 'forUser')->whereUuid('userId');
        Route::get('/{booking}', 'show')->whereUuid('booking');
        Route::delete('/{booking}', 'destroy')->whereUuid('booking');
    });
}
