<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;

// Route Publik (Tanpa Token)
Route::post('/login', [AuthController::class, 'login']);

// Route Terlindungi (Wajib pakai Token)
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
});