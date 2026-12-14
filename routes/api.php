<?php

use App\Http\Controllers\ApiController;
use App\Http\Middleware\TokenAuth;
use Illuminate\Support\Facades\Route;

Route::middleware([TokenAuth::class.':api', 'throttle:120,1'])->prefix('v1')->group(function () {
    Route::get('/ringkasan', [ApiController::class, 'summary']);
    Route::get('/analitik', [ApiController::class, 'analytics']);
    Route::get('/paket', [ApiController::class, 'bundles']);
    Route::get('/promo', [ApiController::class, 'promos']);
});
