<?php

use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\BookingController;
use App\Http\Controllers\Web\ReportController;
use App\Http\Controllers\Web\RoomController;
use Illuminate\Support\Facades\Route;

/************************
 ******** Public ********
 ************************/
Route::get('/', [AuthController::class, 'showLogin'])->name('home');
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.store');

/******* Middleware Protected ********/
Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    /************************
     ** Bookings & Rooms ****
     ************************/
    Route::get('/bookings', [BookingController::class, 'index'])->name('web.bookings.index');
    Route::post('/bookings', [BookingController::class, 'store'])->name('web.bookings.store');
    Route::post('/bookings/{booking}/cancel', [BookingController::class, 'cancel'])->name('web.bookings.cancel');
    Route::get('/rooms/available', [BookingController::class, 'available'])->name('web.rooms.available');

    /************************
     ******** Admin *********
     ************************/
    Route::prefix('admin')->as('web.admin.')->group(function (): void {
        Route::get('/rooms', [RoomController::class, 'index'])->name('rooms.index');
        Route::post('/rooms', [RoomController::class, 'store'])->name('rooms.store');
        Route::post('/rooms/{room}/rates', [RoomController::class, 'storeRate'])->name('rooms.rates.store');

        Route::get('/reports/revenue', [ReportController::class, 'revenue'])->name('reports.revenue');
        Route::get('/currency-rates', [ReportController::class, 'currencyRates'])->name('currency-rates.index');
        Route::post('/currency-rates', [ReportController::class, 'storeCurrencyRate'])->name('currency-rates.store');
    });
});
