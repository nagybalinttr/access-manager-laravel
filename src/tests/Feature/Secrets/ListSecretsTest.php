<?php

use App\Modules\Categories\Models\Category;
use App\Modules\Identity\Models\User;
use App\Modules\Secrets\Models\Secret;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

it('renders the secrets page', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('secrets.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Secrets/Index')
            ->has('secrets.data', 0)
            ->where('filters', ['search' => '', 'category' => ''])
        );
});

it('redirects guests to the login page', function () {
    $this->get(route('secrets.index'))
        ->assertRedirect(route('login'));
});

it('lists only the secrets of the logged-in user', function () {
    $user = User::factory()->create();
    Secret::factory()->for($user)->create(['title' => 'Mine']);
    Secret::factory()->create(['title' => 'Someone else']);

    $this->actingAs($user)
        ->get(route('secrets.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('secrets.data', 1)
            ->where('secrets.data.0.title', 'Mine')
        );
});

it('never sends the password or the notes to the list', function () {
    $category = Category::factory()->create(['name' => 'Email']);
    $secret = Secret::factory()->inCategory($category)->create(['username' => 'anna']);

    $this->actingAs($category->user)
        ->get(route('secrets.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('secrets.data.0', fn (Assert $item) => $item
                ->where('id', $secret->id)
                ->where('title', $secret->title)
                ->where('username', 'anna')
                ->where('category', ['id' => $category->id, 'name' => 'Email'])
            )
        );
});

it('orders the secrets by title and paginates them', function () {
    $user = User::factory()->create();
    Secret::factory()->for($user)->create(['title' => 'Wifi']);
    Secret::factory()->for($user)->create(['title' => 'Email']);
    Secret::factory(10)->for($user)->sequence(fn ($sequence) => ['title' => "Server {$sequence->index}"])->create();

    $this->actingAs($user)
        ->get(route('secrets.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('secrets.data', 10)
            ->where('secrets.data.0.title', 'Email')
            ->where('secrets.total', 12)
        );

    $this->actingAs($user)
        ->get(route('secrets.index', ['page' => 2]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('secrets.data', 2)
            ->where('secrets.data.1.title', 'Wifi')
        );
});

it('filters the secrets by category', function () {
    $category = Category::factory()->create();
    Secret::factory()->inCategory($category)->create(['title' => 'In category']);
    Secret::factory()->for($category->user)->create(['title' => 'Without category']);

    $this->actingAs($category->user)
        ->get(route('secrets.index', ['category' => $category->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('secrets.data', 1)
            ->where('secrets.data.0.title', 'In category')
            ->where('filters.category', (string) $category->id)
        );
});

it('lists the secrets without a category', function () {
    $category = Category::factory()->create();
    Secret::factory()->inCategory($category)->create(['title' => 'In category']);
    Secret::factory()->for($category->user)->create(['title' => 'Without category']);

    $this->actingAs($category->user)
        ->get(route('secrets.index', ['category' => 'none']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('secrets.data', 1)
            ->where('secrets.data.0.title', 'Without category')
        );
});

it('finds secrets whose title contains the search term', function () {
    $user = User::factory()->create();
    Secret::factory()->for($user)->create(['title' => 'Gmail']);
    Secret::factory()->for($user)->create(['title' => 'Work email']);
    Secret::factory()->for($user)->create(['title' => 'FTP']);

    $this->actingAs($user)
        ->get(route('secrets.index', ['search' => 'MAIL']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('secrets.data', 2)
            ->where('filters.search', 'MAIL')
        );
});

it('offers only the categories of the logged-in user as filter options', function () {
    $user = User::factory()->create();
    $mine = Category::factory()->for($user)->create(['name' => 'Email']);
    Category::factory()->create(['name' => 'Someone else']);

    $this->actingAs($user)
        ->get(route('secrets.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('categories', [['id' => $mine->id, 'name' => 'Email']])
        );
});

it('rejects invalid filters', function (array $query) {
    $this->actingAs(User::factory()->create())
        ->get(route('secrets.index', $query))
        ->assertSessionHasErrors(array_keys($query));
})->with([
    'search too long' => [['search' => str_repeat('a', 256)]],
    'search not a string' => [['search' => ['Email']]],
    'unknown category value' => [['category' => 'abc']],
    'category not a string' => [['category' => ['1']]],
]);
