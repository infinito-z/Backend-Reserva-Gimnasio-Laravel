<?php

use App\Http\Controllers\SpaceController;
use Illuminate\Support\Facades\Route;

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
