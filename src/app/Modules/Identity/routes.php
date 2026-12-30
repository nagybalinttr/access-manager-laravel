<?php

use App\Modules\Identity\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])
        ->name('profile.edit');
    Route::put('/profile/preferences', [ProfileController::class, 'updatePreferences'])
        ->name('profile.preferences.update');
});
