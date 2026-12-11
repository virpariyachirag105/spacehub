<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BookingController;
use App\Http\Controllers\Api\V1\CurrencyRateController;
use App\Http\Controllers\Api\V1\LocationController;
use App\Http\Controllers\Api\V1\ReportController;
use App\Http\Controllers\Api\V1\RoomController;
use Illuminate\Support\Facades\Route;

Route::middleware('apiLogs')->group(function (): void {
    /************************
     ******** Public ********
     ************************/
    Route::post('/auth/login', [AuthController::class, 'login'])
        ->middleware('throttle:api-login')
        ->name('auth.login');

    /******* Middleware Protected ********/
    Route::middleware('auth:sanctum')->group(function (): void {
        /************************
         ********* Auth *********
         ************************/
        Route::get('/auth/me', [AuthController::class, 'me'])
            ->middleware('throttle:api-reads')
            ->name('auth.me');
        Route::post('/auth/logout', [AuthController::class, 'logout'])
            ->middleware('throttle:api-writes')
            ->name('auth.logout');

        /************************
         ****** Locations *******
         ************************/
        Route::middleware('throttle:api-reads')->group(function (): void {
            Route::get('/locations', [LocationController::class, 'index'])->name('locations.index');
            // Route::get('/locations/{location}', [LocationController::class, 'show'])->name('locations.show');
        });

        /************************
         **** Rooms & Rates *****
         ************************/
        Route::get('/rooms/available', [BookingController::class, 'available'])
            ->middleware('throttle:api-reads')
            ->name('rooms.available');

        Route::middleware('throttle:api-reads')->group(function (): void {
            Route::get('/rooms', [RoomController::class, 'index'])->name('rooms.index');
            // Route::get('/rooms/{room}', [RoomController::class, 'show'])->name('rooms.show');
        });

        Route::middleware('throttle:api-writes')->group(function (): void {
            Route::post('/rooms', [RoomController::class, 'store'])->name('rooms.store');
            Route::put('/rooms/{room}', [RoomController::class, 'update'])->name('rooms.update');
            Route::post('/rooms/{room}/rates', [RoomController::class, 'storeRate'])->name('rooms.rates.store');
        });

        /************************
         ******* Bookings *******
         ************************/
        Route::middleware('throttle:api-reads')->group(function (): void {
            Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');
            // Route::get('/bookings/{booking}', [BookingController::class, 'show'])->name('bookings.show');
        });

        Route::middleware('throttle:api-writes')->group(function (): void {
            Route::post('/bookings', [BookingController::class, 'store'])->name('bookings.store');
            Route::post('/bookings/{booking}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel');
        });

        /************************
         ** Reports & FX Rates **
         ************************/
        Route::middleware('throttle:api-reads')->group(function (): void {
            Route::get('/reports/revenue', [ReportController::class, 'revenue'])->name('reports.revenue');
            Route::get('/currency-rates', [CurrencyRateController::class, 'index'])->name('currency-rates.index');
        });

        Route::post('/currency-rates', [CurrencyRateController::class, 'store'])
            ->middleware('throttle:api-writes')
            ->name('currency-rates.store');
    });
});
