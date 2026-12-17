<?php

use App\Modules\Categories\Models\Category;
use App\Modules\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

it('finds categories whose name contains the search term', function () {
    $user = User::factory()->create();
    Category::factory()->for($user)->create(['name' => 'Email']);
    Category::factory()->for($user)->create(['name' => 'Gmail accounts']);
    Category::factory()->for($user)->create(['name' => 'FTP']);

    $this->actingAs($user)
        ->get(route('categories.index', ['search' => 'MAIL']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('categories.data', 2)
            ->where('categories.data.0.name', 'Email')
            ->where('categories.data.1.name', 'Gmail accounts')
            ->where('filters.search', 'MAIL')
        );
});

it('searches only the categories of the logged-in user', function () {
    $user = User::factory()->create();
    Category::factory()->for($user)->create(['name' => 'Email']);
    Category::factory()->create(['name' => 'Email of someone else']);

    $this->actingAs($user)
        ->get(route('categories.index', ['search' => 'Email']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('categories.data', 1)
            ->where('categories.data.0.name', 'Email')
        );
});

it('lists every category without a search term', function () {
    $user = User::factory()->create();
    Category::factory(3)->for($user)->create();

    $this->actingAs($user)
        ->get(route('categories.index', ['search' => '   ']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('categories.data', 3)
            ->where('filters.search', '')
        );
});

it('treats % and _ as ordinary characters', function (string $search, string $expected) {
    $user = User::factory()->create();
    Category::factory()->for($user)->create(['name' => '100% secret']);
    Category::factory()->for($user)->create(['name' => 'my_server']);
    Category::factory()->for($user)->create(['name' => 'myXserver']);

    $this->actingAs($user)
        ->get(route('categories.index', ['search' => $search]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('categories.data', 1)
            ->where('categories.data.0.name', $expected)
        );
})->with([
    'percent' => ['%', '100% secret'],
    'underscore' => ['my_', 'my_server'],
]);

it('keeps the search term in the pagination links', function () {
    $user = User::factory()->create();
    Category::factory(15)->for($user)->sequence(fn ($sequence) => ['name' => "Mail {$sequence->index}"])->create();

    $this->actingAs($user)
        ->get(route('categories.index', ['search' => 'Mail']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('categories.total', 15)
            ->where('categories.next_page_url', fn (string $url) => str_contains($url, 'search=Mail'))
        );
});

it('rejects an invalid search term', function (mixed $search) {
    $this->actingAs(User::factory()->create())
        ->get(route('categories.index', ['search' => $search]))
        ->assertSessionHasErrors('search');
})->with([
    'too long' => str_repeat('a', 151),
    'not a string' => [['Email']],
]);
