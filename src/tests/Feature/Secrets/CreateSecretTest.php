<?php

use App\Modules\Categories\Models\Category;
use App\Modules\Identity\Models\User;
use App\Modules\Secrets\Models\Secret;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

function validSecret(array $overrides = []): array
{
    return array_merge([
        'title' => 'Gmail',
        'username' => 'anna@example.com',
        'password' => 'correct-horse-battery-staple',
        'notes' => 'Recovery code: 1234',
        'category_id' => '',
    ], $overrides);
}

it('renders the create page with the categories of the user', function () {
    $user = User::factory()->create();
    $category = Category::factory()->for($user)->create(['name' => 'Email']);
    Category::factory()->create();

    $this->actingAs($user)
        ->get(route('secrets.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Secrets/Create')
            ->where('categories', [['id' => $category->id, 'name' => 'Email']])
        );
});

it('creates a secret in a category of the user', function () {
    $category = Category::factory()->create();

    $this->actingAs($category->user)
        ->post(route('secrets.store'), validSecret(['category_id' => $category->id]))
        ->assertRedirect(route('secrets.show', Secret::sole()))
        ->assertSessionHas('status', 'Secret created.');

    expect(Secret::sole())
        ->title->toBe('Gmail')
        ->username->toBe('anna@example.com')
        ->password->toBe('correct-horse-battery-staple')
        ->notes->toBe('Recovery code: 1234')
        ->user_id->toBe($category->user_id)
        ->category_id->toBe($category->id);
});

it('creates a secret without a category, username, and notes', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('secrets.store'), validSecret(['username' => '', 'notes' => '']))
        ->assertSessionHasNoErrors();

    expect(Secret::sole())
        ->category_id->toBeNull()
        ->username->toBeNull()
        ->notes->toBeNull();
});

it('ignores an owner sent in the request', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    $this->actingAs($user)
        ->post(route('secrets.store'), validSecret(['user_id' => $other->id]));

    expect(Secret::sole()->user_id)->toBe($user->id);
});

it('rejects a category of another user', function () {
    $foreign = Category::factory()->create();

    $this->actingAs(User::factory()->create())
        ->post(route('secrets.store'), validSecret(['category_id' => $foreign->id]))
        ->assertSessionHasErrors('category_id');

    expect(Secret::count())->toBe(0);
});

it('validates the fields', function (string $field, mixed $value) {
    $this->actingAs(User::factory()->create())
        ->post(route('secrets.store'), validSecret([$field => $value]))
        ->assertSessionHasErrors($field);

    expect(Secret::count())->toBe(0);
})->with([
    'title missing' => ['title', ''],
    'title too long' => ['title', str_repeat('a', 256)],
    'username too long' => ['username', str_repeat('a', 256)],
    'password missing' => ['password', ''],
    'password too long' => ['password', str_repeat('a', 256)],
    'notes too long' => ['notes', str_repeat('a', 5001)],
    'category not a number' => ['category_id', 'abc'],
    'category does not exist' => ['category_id', 999],
]);

it('accepts the longest allowed values', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('secrets.store'), validSecret([
            'title' => str_repeat('a', 255),
            'username' => str_repeat('a', 255),
            'password' => str_repeat('a', 255),
            'notes' => str_repeat('a', 5000),
        ]))
        ->assertSessionHasNoErrors();
});

it('redirects guests to the login page', function () {
    $this->post(route('secrets.store'), validSecret())
        ->assertRedirect(route('login'));

    expect(Secret::count())->toBe(0);
});
