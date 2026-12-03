<?php

use App\Http\Middleware\Access;
use App\Http\Middleware\CheckPermission;
use App\Http\Middleware\PrivateResponse;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        commands: __DIR__ . '/../routes/console.php',
        using: fn() => Route::middleware('api')->group(__DIR__ . '/../routes/web.php'),
    )
    ->withMiddleware(function (Middleware $m) {
        $m->redirectGuestsTo(fn() => '/#/login');
        $m->alias(['access' => Access::class, 'permission' => CheckPermission::class]);
        $m->api(append: [PrivateResponse::class]);
    })
    ->withExceptions(fn(Exceptions $e) => $e->shouldRenderJsonWhen(fn() => true))
    ->create();
