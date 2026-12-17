<?php

use App\Modules\Categories\Models\Category;
use App\Modules\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

it('renders the create page', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('categories.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Categories/Create'));
});

it('creates a category for the logged-in user', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('categories.store'), ['name' => 'Email'])
        ->assertRedirect(route('categories.index'))
        ->assertSessionHas('status', 'Category created.');

    expect(Category::sole())
        ->name->toBe('Email')
        ->user_id->toBe($user->id);
});

it('ignores an owner sent in the request', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    $this->actingAs($user)
        ->post(route('categories.store'), ['name' => 'Email', 'user_id' => $other->id]);

    expect(Category::sole()->user_id)->toBe($user->id);
});

it('validates the name', function (mixed $name) {
    $this->actingAs(User::factory()->create())
        ->post(route('categories.store'), ['name' => $name])
        ->assertSessionHasErrors('name');

    expect(Category::count())->toBe(0);
})->with([
    'missing' => '',
    'too long' => str_repeat('a', 151),
    'not a string' => [['Email']],
]);

it('accepts a name of 150 characters', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('categories.store'), ['name' => str_repeat('a', 150)])
        ->assertSessionHasNoErrors();
});

it('rejects a name the user already has', function () {
    $user = User::factory()->create();
    Category::factory()->for($user)->create(['name' => 'Email']);

    $this->actingAs($user)
        ->post(route('categories.store'), ['name' => 'Email'])
        ->assertSessionHasErrors(['name' => 'The name has already been taken.']);
});

it('allows a name that another user already has', function () {
    Category::factory()->create(['name' => 'Email']);

    $this->actingAs(User::factory()->create())
        ->post(route('categories.store'), ['name' => 'Email'])
        ->assertSessionHasNoErrors();

    expect(Category::where('name', 'Email')->count())->toBe(2);
});

it('redirects guests to the login page', function () {
    $this->post(route('categories.store'), ['name' => 'Email'])
        ->assertRedirect(route('login'));

    expect(Category::count())->toBe(0);
});
