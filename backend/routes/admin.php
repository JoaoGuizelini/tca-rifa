<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AuditController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\OrganizerController;
use Illuminate\Support\Facades\Route;

// Inherits /api/admin, auth:sanctum, access and permission from web.php.
Route::get('auditoria', [AuditController::class, 'index'])->name('audit.index');
Route::get('/', [AdminController::class, 'index'])->name('admin.index');
Route::get('documentos/{id}', [OrganizerController::class, 'document'])
    ->whereNumber('id')
    ->name('organizer.document');
Route::post('organizadores/{id}', [OrganizerController::class, 'decide'])
    ->whereNumber('id')
    ->name('organizer.decide');
Route::post('campanhas/{id}', [AdminController::class, 'campaign'])
    ->whereNumber('id')
    ->name('campaign.decide');
Route::post('usuarios/{id}', [AdminController::class, 'suspend'])
    ->whereNumber('id')
    ->name('user.suspend');
Route::apiResource('categorias', CategoryController::class)
    ->only(['store', 'destroy'])
    ->parameters(['categorias' => 'id'])
    ->whereNumber('id')
    ->names(['store' => 'category.store', 'destroy' => 'category.destroy']);
// Keep POST updates for compatibility with the existing frontend contract.
Route::post('categorias/{id}', [CategoryController::class, 'update'])
    ->whereNumber('id')
    ->name('category.update');
