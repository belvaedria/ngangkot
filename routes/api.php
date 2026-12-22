<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\TrayekController;
use App\Http\Controllers\API\NavigasiController;
use App\Http\Controllers\API\DriverAuthController;
use App\Http\Controllers\API\DriverArmadaController;

Route::get('/trayek/{trayek}/angkot-aktif', [TrayekController::class, 'angkotAktif']);
Route::get('/trayeks', [TrayekController::class, 'index']);
Route::get('/trayeks/{kode}', [TrayekController::class, 'show']);
Route::post('/navigasi/cari', [NavigasiController::class, 'searchRoute']);

// Pengemudi (aplikasi mobile)
Route::prefix('driver')->group(function () {
    Route::post('/register', [DriverAuthController::class, 'register'])->middleware('throttle:5,1');
    Route::post('/login', [DriverAuthController::class, 'login'])->middleware('throttle:5,1');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [DriverAuthController::class, 'me']);
        Route::post('/profile', [DriverAuthController::class, 'updateProfile']);
        Route::post('/logout', [DriverAuthController::class, 'logout']);

        // Armada
        Route::get('/trayeks', [DriverArmadaController::class, 'trayeks']);
        Route::get('/angkot', [DriverArmadaController::class, 'index']);
        Route::post('/angkot', [DriverArmadaController::class, 'store']);
        Route::put('/angkot/{id}', [DriverArmadaController::class, 'update']);
        Route::delete('/angkot/{id}', [DriverArmadaController::class, 'destroy']);
    });
});