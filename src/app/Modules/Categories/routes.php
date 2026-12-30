<?php

use App\Modules\Categories\Controllers\CategoryController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/categories', [CategoryController::class, 'index'])
        ->name('categories.index');
    Route::get('/categories/create', [CategoryController::class, 'create'])
        ->name('categories.create');
    Route::post('/categories', [CategoryController::class, 'store'])
        ->name('categories.store');
    Route::get('/categories/{category}/edit', [CategoryController::class, 'edit'])
        ->name('categories.edit')
        ->can('update', 'category');
    Route::put('/categories/{category}', [CategoryController::class, 'update'])
        ->name('categories.update')
        ->can('update', 'category');
    Route::delete('/categories', [CategoryController::class, 'destroyMany'])
        ->name('categories.destroy-many');
    Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])
        ->name('categories.destroy')
        ->can('delete', 'category');
});
