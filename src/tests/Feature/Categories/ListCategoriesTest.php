<?php

use App\Modules\Categories\Models\Category;
use App\Modules\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

it('renders the categories page', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('categories.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Categories/Index')
            ->has('categories.data', 0)
        );
});

it('redirects guests to the login page', function () {
    $this->get(route('categories.index'))
        ->assertRedirect(route('login'));
});

it('lists only the categories of the logged-in user', function () {
    $user = User::factory()->create();
    Category::factory()->for($user)->create(['name' => 'Mine']);
    Category::factory()->create(['name' => 'Someone else']);

    $this->actingAs($user)
        ->get(route('categories.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('categories.data', 1)
            ->where('categories.data.0.name', 'Mine')
        );
});

it('sends only the id and name of each category', function () {
    $user = User::factory()->create();
    $category = Category::factory()->for($user)->create();

    $this->actingAs($user)
        ->get(route('categories.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('categories.data.0', fn (Assert $item) => $item
                ->where('id', $category->id)
                ->where('name', $category->name)
            )
        );
});

it('orders the categories by name', function () {
    $user = User::factory()->create();
    Category::factory()->for($user)->create(['name' => 'Wifi']);
    Category::factory()->for($user)->create(['name' => 'Email']);
    Category::factory()->for($user)->create(['name' => 'FTP']);

    $this->actingAs($user)
        ->get(route('categories.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('categories.data.0.name', 'Email')
            ->where('categories.data.1.name', 'FTP')
            ->where('categories.data.2.name', 'Wifi')
        );
});

it('paginates the categories', function () {
    $user = User::factory()->create();
    Category::factory(25)->for($user)->create();

    $this->actingAs($user)
        ->get(route('categories.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('categories.data', 10)
            ->where('categories.total', 25)
            ->where('categories.last_page', 3)
        );

    $this->actingAs($user)
        ->get(route('categories.index', ['page' => 3]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('categories.data', 5)
            ->where('categories.current_page', 3)
        );
});
