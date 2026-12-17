<?php

use App\Modules\Categories\Models\Category;
use App\Modules\Identity\Models\User;
use App\Modules\Secrets\Models\Secret;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

it('shows the decrypted secret to its owner', function () {
    $category = Category::factory()->create(['name' => 'Email']);
    $secret = Secret::factory()->inCategory($category)->create([
        'title' => 'Gmail',
        'username' => 'anna@example.com',
        'password' => 'correct-horse-battery-staple',
        'notes' => 'Recovery code: 1234',
    ]);

    $this->actingAs($category->user)
        ->get(route('secrets.show', $secret))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Secrets/Show')
            ->where('secret', [
                'id' => $secret->id,
                'title' => 'Gmail',
                'username' => 'anna@example.com',
                'password' => 'correct-horse-battery-staple',
                'notes' => 'Recovery code: 1234',
                'category' => ['id' => $category->id, 'name' => 'Email'],
            ])
        );
});

it('shows a secret without a category', function () {
    $secret = Secret::factory()->create();

    $this->actingAs($secret->user)
        ->get(route('secrets.show', $secret))
        ->assertInertia(fn (Assert $page) => $page->where('secret.category', null));
});

it('forbids showing the secret of another user', function () {
    $secret = Secret::factory()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('secrets.show', $secret))
        ->assertForbidden();
});

it('returns not found for a missing secret', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('secrets.show', 999))
        ->assertNotFound();
});

it('redirects guests to the login page', function () {
    $secret = Secret::factory()->create();

    $this->get(route('secrets.show', $secret))
        ->assertRedirect(route('login'));
});
