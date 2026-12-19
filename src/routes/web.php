<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome');
});

// Unknown URLs also go through the web middleware group, so the 404 error
// page has the session and the shared props (logged-in user, app name).
Route::fallback(fn () => abort(404));
