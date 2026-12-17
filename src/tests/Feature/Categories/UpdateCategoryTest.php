<?php

use App\Modules\Categories\Models\Category;
use App\Modules\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

it('renders the edit page with the category', function () {
    $category = Category::factory()->create(['name' => 'Email']);

    $this->actingAs($category->user)
        ->get(route('categories.edit', $category))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Categories/Edit')
            ->where('category', ['id' => $category->id, 'name' => 'Email'])
        );
});

it('updates the category', function () {
    $category = Category::factory()->create(['name' => 'Email']);

    $this->actingAs($category->user)
        ->put(route('categories.update', $category), ['name' => 'Mail'])
        ->assertRedirect(route('categories.index'))
        ->assertSessionHas('status', 'Category updated.');

    expect($category->fresh()->name)->toBe('Mail');
});

it('allows saving the category with its own name', function () {
    $category = Category::factory()->create(['name' => 'Email']);

    $this->actingAs($category->user)
        ->put(route('categories.update', $category), ['name' => 'Email'])
        ->assertSessionHasNoErrors();
});

it('rejects the name of another category of the user', function () {
    $user = User::factory()->create();
    Category::factory()->for($user)->create(['name' => 'Email']);
    $category = Category::factory()->for($user)->create(['name' => 'FTP']);

    $this->actingAs($user)
        ->put(route('categories.update', $category), ['name' => 'Email'])
        ->assertSessionHasErrors('name');

    expect($category->fresh()->name)->toBe('FTP');
});

it('forbids editing the category of another user', function () {
    $category = Category::factory()->create(['name' => 'Email']);

    $this->actingAs(User::factory()->create())
        ->get(route('categories.edit', $category))
        ->assertForbidden();
});

it('forbids updating the category of another user', function () {
    $category = Category::factory()->create(['name' => 'Email']);

    $this->actingAs(User::factory()->create())
        ->put(route('categories.update', $category), ['name' => 'Hacked'])
        ->assertForbidden();

    expect($category->fresh()->name)->toBe('Email');
});
