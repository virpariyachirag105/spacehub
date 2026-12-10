<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BookingController;
use App\Http\Controllers\Api\V1\CurrencyRateController;
use App\Http\Controllers\Api\V1\LocationController;
use App\Http\Controllers\Api\V1\ReportController;
use App\Http\Controllers\Api\V1\RoomController;
use Illuminate\Support\Facades\Route;

Route::middleware('apiLogs')->group(function (): void {
    Route::post('/auth/login', [AuthController::class, 'login'])
        ->middleware('throttle:api-login')
        ->name('auth.login');

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('/auth/me', [AuthController::class, 'me'])
            ->middleware('throttle:api-reads')
            ->name('auth.me');

        Route::post('/auth/logout', [AuthController::class, 'logout'])
            ->middleware('throttle:api-writes')
            ->name('auth.logout');

        Route::get('/locations', [LocationController::class, 'index'])
            ->middleware('throttle:api-reads')
            ->name('locations.index');

        Route::get('/locations/{location}', [LocationController::class, 'show'])
            ->middleware('throttle:api-reads')
            ->name('locations.show');

        Route::middleware('throttle:api-reads')->group(function (): void {
            Route::get('/rooms/available', [BookingController::class, 'available'])->name('rooms.available');
            Route::get('/rooms', [RoomController::class, 'index'])->name('rooms.index');
            Route::get('/rooms/{room}', [RoomController::class, 'show'])->name('rooms.show');

            Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');
            Route::get('/bookings/{booking}', [BookingController::class, 'show'])->name('bookings.show');

            Route::get('/currency-rates', [CurrencyRateController::class, 'index'])->name('currency-rates.index');
            Route::get('/reports/revenue', [ReportController::class, 'revenue'])->name('reports.revenue');
        });

        Route::middleware('throttle:api-writes')->group(function (): void {
            Route::post('/rooms', [RoomController::class, 'store'])->name('rooms.store');
            Route::put('/rooms/{room}', [RoomController::class, 'update'])->name('rooms.update');
            Route::post('/rooms/{room}/rates', [RoomController::class, 'storeRate'])->name('rooms.rates.store');

            Route::post('/bookings', [BookingController::class, 'store'])->name('bookings.store');
            Route::post('/bookings/{booking}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel');

            Route::post('/currency-rates', [CurrencyRateController::class, 'store'])->name('currency-rates.store');
        });
    });
});
