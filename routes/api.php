<?php

use App\Http\Controllers\Api\MobileApiController;
use Illuminate\Support\Facades\Route;

Route::post('/auth/login', [MobileApiController::class, 'login']);

Route::middleware('api.token')->group(function () {
    Route::post('/auth/logout', [MobileApiController::class, 'logout']);
    Route::get('/bootstrap', [MobileApiController::class, 'bootstrap']);
    Route::get('/orders', [MobileApiController::class, 'orders']);
    Route::post('/orders', [MobileApiController::class, 'storeOrder'])
        ->middleware('role:patron,muhasebe,satisci');
});
