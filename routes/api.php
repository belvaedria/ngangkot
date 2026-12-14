<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\TrayekController;
use App\Http\Controllers\API\NavigasiController;
use App\Http\Controllers\API\GooglePlacesController;
use App\Http\Controllers\API\DriverTrackingController;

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
