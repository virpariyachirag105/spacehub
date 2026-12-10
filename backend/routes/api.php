<?php

use Illuminate\Support\Facades\Route;

/*
 * V1 API Routes
 */
Route::prefix('v1')->as('v1.')->group(function (): void {
    require __DIR__.'/api/v1/api.php';
});
