<?php

use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\SessionController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\EnrollmentController;
use App\Http\Controllers\GymController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\MembershipController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\SpaceController;
use App\Http\Middleware\EnsureGymMember;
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

Route::controller(InvitationController::class)->prefix('invitations/{token}')->group(function (): void {
    Route::get('/', 'show');
    Route::post('/accept', 'accept')->middleware('auth:sanctum');
});

Route::prefix('gyms/{gym}')->where(['gym' => Gym::SLUG_PATTERN])->middleware(SetCurrentGym::class)->group(function (): void {
    Route::get('/', [GymController::class, 'show']);
    Route::post('/join', [MemberController::class, 'join'])->middleware('auth:sanctum');

    // Todo lo demás es solo para quien pertenece al gimnasio.
    Route::middleware(['auth:sanctum', EnsureGymMember::class])->group(function (): void {
        Route::post('/invitations', [InvitationController::class, 'store']);

        Route::controller(MemberController::class)->prefix('members')->group(function (): void {
            Route::get('/', 'index');
            Route::put('/{member}/role', 'updateRole')->whereUuid('member');
            Route::put('/{member}/suspension', 'suspend')->whereUuid('member');
            Route::delete('/{member}/suspension', 'reactivate')->whereUuid('member');
        });

        Route::controller(SpaceController::class)->prefix('spaces')->group(function (): void {
            Route::get('/', 'index');
            Route::post('/', 'store');
            Route::get('/available', 'available');
            Route::get('/{space}', 'show')->whereUuid('space');
            Route::delete('/{space}', 'destroy')->whereUuid('space');
        });

        Route::get('/schedule', ScheduleController::class);

        Route::controller(EnrollmentController::class)->group(function (): void {
            Route::post('/sessions/{session}/enrollments', 'store')->whereUuid('session');
            Route::get('/enrollments/mine', 'mine');
            Route::delete('/enrollments/{enrollment}', 'destroy')->whereUuid('enrollment');
        });

        Route::controller(MembershipController::class)->group(function (): void {
            Route::get('/plans', 'plans');
            Route::get('/memberships/mine', 'mine');
        });

        Route::controller(BookingController::class)->prefix('bookings')->group(function (): void {
            Route::post('/', 'store');
            Route::get('/mine', 'mine');
            Route::get('/user/{userId}', 'forUser')->whereUuid('userId');
            Route::get('/{booking}', 'show')->whereUuid('booking');
            Route::delete('/{booking}', 'destroy')->whereUuid('booking');
        });
    });
});
