<?php

use App\Http\Controllers\Api\AccountController;
use Illuminate\Support\Facades\Route;

// Inherits /api; login and registration issue Sanctum personal access tokens.

Route::middleware('throttle:8,1')->group(function () {
    Route::post('login', [AccountController::class, 'login']);
    Route::post('cadastro', [AccountController::class, 'store']);
});

Route::post('logout', [AccountController::class, 'logout'])->middleware('auth:sanctum');
