<?php

use App\Modules\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

it('sends the session lifetime in seconds to logged-in users', function () {
    $this->actingAs(User::factory()->create())
        ->get('/categories')
        ->assertInertia(fn (Assert $page) => $page->where('sessionLifetime', 15 * 60));
});

it('follows the configured session lifetime', function () {
    config(['session.lifetime' => 3]);

    $this->actingAs(User::factory()->create())
        ->get('/secrets')
        ->assertInertia(fn (Assert $page) => $page->where('sessionLifetime', 180));
});

it('sends no session lifetime to guests', function () {
    $this->get('/login')
        ->assertInertia(fn (Assert $page) => $page->where('sessionLifetime', null));
});
