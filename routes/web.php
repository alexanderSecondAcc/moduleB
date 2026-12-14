<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\IngredientController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\RecipeController;
use App\Http\Controllers\Admin\StepController;
use App\Http\Controllers\FakePaymentController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');

// Тестовая страница оплаты (имитация платёжного сервера для локальной проверки)
Route::get('/pay', FakePaymentController::class)->name('fake-pay');

// ---------------- Админ-панель: {{site-url}}/admin ----------------
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->name('login.submit');

    Route::middleware(['auth', 'admin'])->group(function () {
        Route::redirect('/', '/admin/recipes')->name('home');
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');

        // Рецепты (+ восстановление и окончательное удаление)
        Route::patch('recipes/{recipe}/restore', [RecipeController::class, 'restore'])->withTrashed()->name('recipes.restore');
        Route::delete('recipes/{recipe}/force', [RecipeController::class, 'forceDelete'])->withTrashed()->name('recipes.force');
        Route::resource('recipes', RecipeController::class)->except('show')->withTrashed();

        // Шаги рецепта: /admin/recipes/{recipe}/steps
        Route::resource('recipes.steps', StepController::class)->except('show')->shallow()->withTrashed();

        Route::resource('ingredients', IngredientController::class)->except('show');
        Route::resource('categories', CategoryController::class)->except('show');

        Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
        Route::delete('orders/{purchase}', [OrderController::class, 'destroy'])->name('orders.destroy');
    });
});
