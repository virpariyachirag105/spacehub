<?php

use App\Http\Controllers\Api\V1\AuthController;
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
    });
});
