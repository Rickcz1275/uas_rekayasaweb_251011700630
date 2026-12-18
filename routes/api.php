<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BukuController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\PeminjamanController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('/auth/login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        Route::get('/dashboard/ringkasan', [DashboardController::class, 'ringkasan']);

        Route::get('/buku', [BukuController::class, 'index']);
        Route::get('/buku/{buku}', [BukuController::class, 'show']);

        Route::middleware('role:admin')->group(function () {
            Route::post('/buku', [BukuController::class, 'store']);
            Route::match(['put', 'patch'], '/buku/{buku}', [BukuController::class, 'update']);
            Route::delete('/buku/{buku}', [BukuController::class, 'destroy']);

            Route::get('/peminjaman', [PeminjamanController::class, 'index']);
            Route::post('/peminjaman', [PeminjamanController::class, 'store']);
            Route::post('/peminjaman/{peminjaman}/kembalikan', [PeminjamanController::class, 'kembalikan']);
        });
    });
});