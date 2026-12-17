<?php

use App\Modules\Categories\Models\Category;
use App\Modules\Identity\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('creates categories owned by a user with the factory', function () {
    $user = User::factory()->create();

    $category = Category::factory()->for($user)->create();

    expect($category->user->is($user))->toBeTrue();
});

it('does not allow the owner to be mass assigned', function () {
    $category = new Category(['name' => 'Email', 'user_id' => 1]);

    expect($category->name)->toBe('Email')
        ->and($category->user_id)->toBeNull();
});

it('rejects two categories with the same name for one user', function () {
    $user = User::factory()->create();
    Category::factory()->for($user)->create(['name' => 'Email']);

    Category::factory()->for($user)->create(['name' => 'Email']);
})->throws(UniqueConstraintViolationException::class);

it('allows the same name for different users', function () {
    Category::factory()->create(['name' => 'Email']);
    Category::factory()->create(['name' => 'Email']);

    expect(Category::where('name', 'Email')->count())->toBe(2);
});

it('treats names with different letter case as different', function () {
    $user = User::factory()->create();
    Category::factory()->for($user)->create(['name' => 'Email']);
    Category::factory()->for($user)->create(['name' => 'email']);

    expect(Category::where('user_id', $user->id)->count())->toBe(2);
});

it('deletes the categories together with their user', function () {
    $user = User::factory()->create();
    Category::factory(3)->for($user)->create();
    $other = Category::factory()->create();

    $user->delete();

    expect(Category::count())->toBe(1)
        ->and(Category::first()->is($other))->toBeTrue();
});

it('seeds categories for the test user', function () {
    $this->seed();

    expect(User::where('email', 'test@example.com')->first())
        ->not->toBeNull();
    expect(Category::count())->toBe(25);
});
