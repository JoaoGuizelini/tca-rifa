<?php

use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Api\AreaController;
use App\Http\Controllers\Api\CampaignController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\OrganizerController;
use App\Http\Controllers\Api\ReservationController;
use Illuminate\Support\Facades\Route;

// Inherits /api, auth:sanctum, access and permission from web.php.
Route::get('eu', [AccountController::class, 'show'])->name('account.show');
Route::apiResource('categorias', CategoryController::class)
    ->only(['index'])
    ->names(['index' => 'category.index']);
Route::get('campanhas', [CampaignController::class, 'index'])->name('campaign.index');
Route::get('campanhas/{id}', [CampaignController::class, 'show'])
    ->whereNumber('id')
    ->name('campaign.show');
Route::get('organizadores/{id}', [OrganizerController::class, 'show'])
    ->whereNumber('id')
    ->name('organizer.show');
Route::get('fotos/{name}', [CampaignController::class, 'photo'])->name('campaign.photo');
Route::get('area', [AreaController::class, 'index'])->name('area.index');
Route::get('estudio', [AreaController::class, 'studio'])->name('studio.index');
Route::post('verificacao', [OrganizerController::class, 'store'])->name('organizer.store');
Route::post('campanhas/{id}/reservar', [ReservationController::class, 'store'])
    ->whereNumber('id')
    ->name('reservation.store');
Route::post('reservas/{id}/confirmar', [ReservationController::class, 'confirm'])
    ->whereNumber('id')
    ->name('reservation.confirm');
Route::post('estudio/campanhas', [CampaignController::class, 'store'])->name('campaign.store');
Route::post('estudio/campanhas/{id}', [CampaignController::class, 'update'])
    ->whereNumber('id')
    ->name('campaign.update');
Route::post('estudio/campanhas/{id}/status', [CampaignController::class, 'change'])
    ->whereNumber('id')
    ->name('campaign.change');
