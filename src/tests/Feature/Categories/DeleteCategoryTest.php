<?php

use App\Modules\Categories\Models\Category;
use App\Modules\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('deletes the category', function () {
    $category = Category::factory()->create();

    $this->actingAs($category->user)
        ->delete(route('categories.destroy', $category))
        ->assertRedirect(route('categories.index'))
        ->assertSessionHas('status', 'Category deleted.');

    expect(Category::count())->toBe(0);
});

it('forbids deleting the category of another user', function () {
    $category = Category::factory()->create();

    $this->actingAs(User::factory()->create())
        ->delete(route('categories.destroy', $category))
        ->assertForbidden();

    expect(Category::count())->toBe(1);
});
