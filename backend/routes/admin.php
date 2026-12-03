<?php

use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AuditController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\OrganizerController;
use Illuminate\Support\Facades\Route;

// Inherits /api/admin, web, access, auth.session and permission from web.php.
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
Route::post('categorias', [CategoryController::class, 'store'])->name('category.store');
Route::post('categorias/{id}', [CategoryController::class, 'update'])
    ->whereNumber('id')
    ->name('category.update');
Route::delete('categorias/{id}', [CategoryController::class, 'destroy'])
    ->whereNumber('id')
    ->name('category.destroy');
