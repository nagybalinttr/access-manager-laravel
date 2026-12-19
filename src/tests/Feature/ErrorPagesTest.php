<?php

use App\Modules\Identity\Models\User;
use App\Modules\Secrets\Models\Secret;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['app.debug' => false]);

    Route::middleware('web')->group(function () {
        Route::get('/test-errors/server', fn () => throw new RuntimeException('Something broke.'));
        Route::get('/test-errors/maintenance', fn () => abort(503));
    });
});

it('shows the error page for a forbidden secret', function () {
    $secret = Secret::factory()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('secrets.show', $secret))
        ->assertForbidden()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Error')
            ->where('status', 403)
            ->where('auth.user.id', auth()->id()));
});

it('shows the error page for a missing secret', function () {
    $this->actingAs(User::factory()->create())
        ->get('/secrets/999999')
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page->component('Error')->where('status', 404));
});

it('shows the error page for an unknown URL', function () {
    $this->get('/does-not-exist')
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Error')
            ->where('status', 404)
            ->where('appName', config('app.name'))
            ->where('auth.user', null));
});

it('knows the logged-in user on an unknown URL', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/does-not-exist')
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page->component('Error')->where('auth.user.id', $user->id));
});

it('shows the error page for a server error without the exception message', function () {
    $response = $this->get('/test-errors/server');

    $response->assertInternalServerError()
        ->assertInertia(fn (Assert $page) => $page->component('Error')->where('status', 500));
    expect($response->getContent())->not->toContain('Something broke.');
});

it('shows the error page during maintenance', function () {
    $this->get('/test-errors/maintenance')
        ->assertServiceUnavailable()
        ->assertInertia(fn (Assert $page) => $page->component('Error')->where('status', 503));
});

it('keeps the detailed error page when debug mode is on', function () {
    config(['app.debug' => true]);

    $this->get('/test-errors/server')
        ->assertInternalServerError()
        ->assertSee('Something broke.');
});

it('answers JSON requests with JSON', function () {
    $this->getJson('/does-not-exist')
        ->assertNotFound()
        ->assertJsonStructure(['message']);
});
