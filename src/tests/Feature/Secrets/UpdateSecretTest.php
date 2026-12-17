<?php

use App\Modules\Categories\Models\Category;
use App\Modules\Identity\Models\User;
use App\Modules\Secrets\Models\Secret;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

it('renders the edit page with the secret and the categories of the user', function () {
    $category = Category::factory()->create(['name' => 'Email']);
    $secret = Secret::factory()->inCategory($category)->create(['password' => 'old-password']);

    $this->actingAs($secret->user)
        ->get(route('secrets.edit', $secret))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Secrets/Edit')
            ->where('secret.password', 'old-password')
            ->where('secret.category.id', $category->id)
            ->where('categories', [['id' => $category->id, 'name' => 'Email']])
        );
});

it('updates the secret and moves it to another category', function () {
    $user = User::factory()->create();
    $from = Category::factory()->for($user)->create();
    $to = Category::factory()->for($user)->create();
    $secret = Secret::factory()->inCategory($from)->create();

    $this->actingAs($user)
        ->put(route('secrets.update', $secret), [
            'title' => 'New title',
            'username' => 'new-user',
            'password' => 'new-password',
            'notes' => '',
            'category_id' => $to->id,
        ])
        ->assertRedirect(route('secrets.show', $secret))
        ->assertSessionHas('status', 'Secret updated.');

    expect($secret->fresh())
        ->title->toBe('New title')
        ->username->toBe('new-user')
        ->password->toBe('new-password')
        ->notes->toBeNull()
        ->category_id->toBe($to->id);
});

it('removes the category of a secret', function () {
    $category = Category::factory()->create();
    $secret = Secret::factory()->inCategory($category)->create();

    $this->actingAs($secret->user)
        ->put(route('secrets.update', $secret), [
            'title' => $secret->title,
            'password' => 'a-password',
            'category_id' => '',
        ])
        ->assertSessionHasNoErrors();

    expect($secret->fresh()->category_id)->toBeNull();
});

it('rejects moving the secret to a category of another user', function () {
    $secret = Secret::factory()->create();
    $foreign = Category::factory()->create();

    $this->actingAs($secret->user)
        ->put(route('secrets.update', $secret), [
            'title' => $secret->title,
            'password' => 'a-password',
            'category_id' => $foreign->id,
        ])
        ->assertSessionHasErrors('category_id');

    expect($secret->fresh()->category_id)->toBeNull();
});

it('forbids editing the secret of another user', function () {
    $secret = Secret::factory()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('secrets.edit', $secret))
        ->assertForbidden();
});

it('forbids updating the secret of another user', function () {
    $secret = Secret::factory()->create(['title' => 'Gmail']);

    $this->actingAs(User::factory()->create())
        ->put(route('secrets.update', $secret), [
            'title' => 'Hacked',
            'password' => 'hacked',
        ])
        ->assertForbidden();

    expect($secret->fresh()->title)->toBe('Gmail');
});
