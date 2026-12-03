<?php

use Illuminate\Support\Facades\Route;

// HTTP routes inherit the stateless api group; authentication uses Bearer tokens.
Route::prefix('api')->group(function () {
    require __DIR__ . '/auth.php';

    Route::middleware(['auth:sanctum', 'access', 'permission'])->group(function () {
        require __DIR__ . '/api.php';

        Route::prefix('admin')->group(__DIR__ . '/admin.php');
    });
});
