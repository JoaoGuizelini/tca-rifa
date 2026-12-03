<?php

use Illuminate\Support\Facades\Route;

// All HTTP route files inherit the web middleware group for sessions and CSRF.
// api.php is loaded here, rather than as Laravel's stateless API route group.
Route::prefix('api')->group(function () {
    require __DIR__ . '/auth.php';

    Route::middleware(['access', 'auth.session', 'permission'])->group(function () {
        require __DIR__ . '/api.php';

        Route::prefix('admin')->group(__DIR__ . '/admin.php');
    });
});
