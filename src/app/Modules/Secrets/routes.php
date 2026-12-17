<?php

use App\Modules\Secrets\Controllers\SecretController;
use Illuminate\Support\Facades\Route;

// Secret pages contain decrypted passwords: the browser must not store them
// in its cache (no-store), and Inertia encrypts them in the browser history.
Route::middleware(['web', 'auth', 'cache.headers:no_store;private', 'inertia.encrypt'])->group(function () {
    Route::get('/secrets', [SecretController::class, 'index'])
        ->name('secrets.index');
    Route::get('/secrets/create', [SecretController::class, 'create'])
        ->name('secrets.create');
    Route::post('/secrets', [SecretController::class, 'store'])
        ->name('secrets.store');
    Route::get('/secrets/{secret}', [SecretController::class, 'show'])
        ->name('secrets.show')
        ->can('view', 'secret');
    Route::get('/secrets/{secret}/edit', [SecretController::class, 'edit'])
        ->name('secrets.edit')
        ->can('update', 'secret');
    Route::put('/secrets/{secret}', [SecretController::class, 'update'])
        ->name('secrets.update')
        ->can('update', 'secret');
    Route::delete('/secrets/{secret}', [SecretController::class, 'destroy'])
        ->name('secrets.destroy')
        ->can('delete', 'secret');
});
