<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BookController;
use App\Http\Controllers\Api\BookReservationController;
use App\Http\Controllers\HealthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
| Seluruh endpoint selain /login dan /health wajib menggunakan token Sanctum.
*/

// Endpoint Publik
Route::get('/health', [HealthController::class, 'check']);
Route::get('/metrics', [\App\Http\Controllers\MetricsController::class, 'metrics']);
Route::post('/login', [AuthController::class, 'login']);

// Endpoint Terproteksi Token (Bearer Token Sanctum)
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);

    // Resource CRUD Buku Lengkap
    Route::apiResource('books', BookController::class);

    // Fitur Reservasi Buku (Hold)
    Route::get('/reservations', [BookReservationController::class, 'index']);
    Route::post('/books/{book}/reservations', [BookReservationController::class, 'store']);
    Route::delete('/reservations/{reservation}', [BookReservationController::class, 'destroy']);
});
