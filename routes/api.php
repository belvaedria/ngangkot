<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\TrayekController;
use App\Http\Controllers\API\NavigasiController;
use App\Http\Controllers\API\GooglePlacesController;
use App\Http\Controllers\API\DriverTrackingController;
use App\Http\Controllers\API\EdukasiController;
use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\LaporanController;
use App\Http\Controllers\API\DriverArmadaController;
<<<<<<< Updated upstream
use App\Http\Controllers\API\LokasiTersimpanController;
use App\Http\Controllers\API\GooglePlacesController;
use App\Http\Controllers\API\DriverTrackingController;
use App\Http\Controllers\API\EdukasiController;
use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\LaporanController;
=======
use App\Http\Controllers\API\DriverAuthController;
>>>>>>> Stashed changes

// Informasi trayek
Route::get('/trayeks', [TrayekController::class, 'index']);
Route::get('/trayeks/{kode}', [TrayekController::class, 'show']);

Route::get(
    '/trayek/{trayek}/angkot-aktif',
    [TrayekController::class, 'angkotAktif']
);

Route::get('/angkot-aktif', [TrayekController::class, 'semuaAngkotAktif']);

// Navigasi
Route::post(
    '/navigasi/cari',
    [NavigasiController::class, 'searchRoute']
);

// Google Places
Route::get('/places/search', [
    GooglePlacesController::class, 'search'
])->middleware('throttle:60,1');

Route::get('/places/detail', [
    GooglePlacesController::class, 'detail'
])->middleware('throttle:60,1');

Route::get('/places/reverse', [
    GooglePlacesController::class, 'reverse'
])->middleware('throttle:60,1');

// Pengemudi (aplikasi mobile)
Route::prefix('driver')->group(function () {
    Route::post('/register', [DriverAuthController::class, 'register'])->middleware('throttle:5,1');
    Route::post('/login', [DriverAuthController::class, 'login'])->middleware('throttle:5,1');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [DriverAuthController::class, 'me']);
        Route::post('/profile', [DriverAuthController::class, 'updateProfile']);
        Route::post('/logout', [DriverAuthController::class, 'logout']);

        Route::get('/trayeks', [DriverArmadaController::class, 'trayeks']);
        Route::get('/angkot', [DriverArmadaController::class, 'index']);
        Route::post('/angkot', [DriverArmadaController::class, 'store']);
        Route::put('/angkot/{id}', [DriverArmadaController::class, 'update']);
        Route::delete('/angkot/{id}', [DriverArmadaController::class, 'destroy']);

        // Pelacakan GPS
        Route::post('/tracking/start', [DriverTrackingController::class, 'start']);
        Route::post('/tracking/update', [DriverTrackingController::class, 'update']);
        Route::post('/tracking/stop', [DriverTrackingController::class, 'stop']);
    });
});

<<<<<<< Updated upstream
Route::get(
    '/trayek/{trayek}/angkot-aktif',
    [TrayekController::class, 'angkotAktif']
);

Route::get('/angkot-aktif', [TrayekController::class, 'semuaAngkotAktif']);

// Navigasi
Route::post(
    '/navigasi/cari',
    [NavigasiController::class, 'searchRoute']
)->middleware('api.token:optional');

// Google Places
Route::get('/places/search', [
    GooglePlacesController::class, 'search'
])->middleware('throttle:60,1');

Route::get('/places/detail', [
    GooglePlacesController::class, 'detail'
])->middleware('throttle:60,1');

Route::get('/places/reverse', [
    GooglePlacesController::class, 'reverse'
])->middleware('throttle:60,1');

// Pelacakan GPS pengemudi
Route::prefix('driver/tracking')
    ->middleware('throttle:30,1')
    ->group(function () {

        Route::post('/start', [
            DriverTrackingController::class, 'start'
        ]);

        Route::post('/update', [
            DriverTrackingController::class, 'update'
        ]);

        Route::post('/stop', [
            DriverTrackingController::class, 'stop'
        ]);
    });
=======
>>>>>>> Stashed changes
Route::get('/edukasi', [EdukasiController::class, 'index']);

Route::post('/auth/login', [AuthController::class, 'login']);
Route::post('/auth/register', [AuthController::class, 'register']);
Route::get('/laporan-publik', [LaporanController::class, 'publik']);
Route::get('/laporan-foto/{filename}', [LaporanController::class, 'foto']);

Route::middleware('api.token')->group(function () {
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);

<<<<<<< Updated upstream
    Route::get('/navigasi/riwayat', [NavigasiController::class, 'history']);
    Route::get('/lokasi-tersimpan', [LokasiTersimpanController::class, 'index']);
    Route::post('/lokasi-tersimpan', [LokasiTersimpanController::class, 'store']);
    Route::delete('/lokasi-tersimpan/{id}', [LokasiTersimpanController::class, 'destroy'])->whereNumber('id');

=======
>>>>>>> Stashed changes
    Route::get('/laporan', [LaporanController::class, 'index']);
    Route::post('/laporan', [LaporanController::class, 'store']);
    Route::put('/laporan/{laporan}', [LaporanController::class, 'update']);
    Route::post('/laporan/{laporan}', [LaporanController::class, 'update']);
    Route::delete('/laporan/{laporan}', [LaporanController::class, 'destroy']);
<<<<<<< Updated upstream
});

=======
});
>>>>>>> Stashed changes
