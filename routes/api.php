<?php

use App\Http\Controllers\Api\JadvalController;
use Illuminate\Support\Facades\Route;

// Kamera veb-ilovasi (rks_recorder) shu yerdan raqam -> marker jadvalini oladi.
// Sarlavha: Authorization: Bearer <RKS_API_TOKEN>
Route::middleware('rks.token')->prefix('v1')->group(function () {
    Route::get('/ping', [JadvalController::class, 'ping']);
    Route::get('/jadval', [JadvalController::class, 'jadval']);
});
