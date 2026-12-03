<?php

use App\Http\Controllers\Api\AccountController;
use Illuminate\Support\Facades\Route;

// Inherits /api and web middleware from web.php.
Route::get('csrf', [AccountController::class, 'csrf']);

Route::middleware('throttle:8,1')->group(function () {
    Route::post('login', [AccountController::class, 'login']);
    Route::post('cadastro', [AccountController::class, 'store']);
});

Route::post('logout', [AccountController::class, 'logout']);
