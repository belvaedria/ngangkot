<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\TrayekController;
use App\Http\Controllers\API\NavigasiController;
use App\Http\Controllers\API\EdukasiController;
use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\LaporanController;

Route::get('/trayek/{trayek}/angkot-aktif', [TrayekController::class, 'angkotAktif']);
Route::get('/trayeks', [TrayekController::class, 'index']);
Route::get('/trayeks/{kode}', [TrayekController::class, 'show']);
Route::post('/navigasi/cari', [NavigasiController::class, 'searchRoute']);

Route::get('/edukasi', [EdukasiController::class, 'index']);

Route::post('/auth/login', [AuthController::class, 'login']);
Route::post('/auth/register', [AuthController::class, 'register']);
Route::get('/laporan-publik', [LaporanController::class, 'publik']);
Route::get('/laporan-foto/{filename}', [LaporanController::class, 'foto']);

Route::middleware('api.token')->group(function () {
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    Route::get('/laporan', [LaporanController::class, 'index']);
    Route::post('/laporan', [LaporanController::class, 'store']);
    Route::put('/laporan/{laporan}', [LaporanController::class, 'update']);
    Route::post('/laporan/{laporan}', [LaporanController::class, 'update']);
    Route::delete('/laporan/{laporan}', [LaporanController::class, 'destroy']);
});

