<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\FavoriteController;
use App\Http\Controllers\Api\PurchaseController;
use App\Http\Controllers\Api\RecipeController;
use App\Http\Controllers\Api\StepProgressController;
use App\Http\Controllers\Api\WebhookController;
use Illuminate\Support\Facades\Route;

// Все маршруты имеют префикс /recipe-api (см. bootstrap/app.php)

// Публичные маршруты
Route::post('register', [AuthController::class, 'register']);
Route::post('auth', [AuthController::class, 'auth']);
Route::post('webhook', WebhookController::class)->name('api.webhook');

// Только авторизованные пользователи с ролью user (Bearer-токен Sanctum)
Route::middleware(['auth:sanctum', 'role.user'])->group(function () {
    Route::get('recipes', [RecipeController::class, 'index']);
    Route::get('recipes/{id}', [RecipeController::class, 'show']);

    Route::get('favorites', [FavoriteController::class, 'index']);
    Route::post('favorites', [FavoriteController::class, 'store']);
    Route::delete('favorites/{recipeId}', [FavoriteController::class, 'destroy']);

    Route::post('purchase', [PurchaseController::class, 'store']);
    Route::get('purchases', [PurchaseController::class, 'index']);
    Route::get('purchase/{id}', [PurchaseController::class, 'show']);
    Route::get('purchase/{id}/progress', [PurchaseController::class, 'progress']);

    Route::post('steps/{stepId}/complete', [StepProgressController::class, 'complete']);
});
