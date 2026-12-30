<?php

use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\SessionController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\GymController;
use App\Http\Controllers\SpaceController;
use App\Http\Middleware\SetCurrentGym;
use App\Models\Gym;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function (): void {
    Route::post('/register', [SessionController::class, 'register'])->middleware('throttle:mail');
    Route::post('/login', [SessionController::class, 'login'])->middleware('throttle:login');
    Route::post('/forgot-password', [PasswordController::class, 'forgot'])->middleware('throttle:mail');
    Route::post('/reset-password', [PasswordController::class, 'reset'])->middleware('throttle:login');
    Route::post('/verify-email', [EmailVerificationController::class, 'verify']);

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('/me', [SessionController::class, 'show']);
        Route::post('/logout', [SessionController::class, 'destroy']);
        Route::post('/verify-email/resend', [EmailVerificationController::class, 'send'])->middleware('throttle:mail');
    });
});

Route::prefix('gyms/{gym}')->where(['gym' => Gym::SLUG_PATTERN])->middleware(SetCurrentGym::class)->group(function (): void {
    Route::get('/', [GymController::class, 'show']);

    Route::controller(SpaceController::class)->prefix('spaces')->group(function (): void {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::get('/available', 'available');
        Route::get('/{space}', 'show')->whereUuid('space');
        Route::delete('/{space}', 'destroy')->whereUuid('space');
    });

    Route::controller(BookingController::class)->prefix('bookings')->group(function (): void {
        Route::post('/', 'store');
        Route::get('/user/{userId}', 'forUser')->whereUuid('userId');
        Route::get('/{booking}', 'show')->whereUuid('booking');
        Route::delete('/{booking}', 'destroy')->whereUuid('booking');
    });
});
