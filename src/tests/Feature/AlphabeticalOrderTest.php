<?php

use App\Modules\Categories\Models\Category;
use App\Modules\Identity\Models\User;
use App\Modules\Secrets\Models\Secret;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

// Byte order (the default collation on the alpine image) would give
// "Bank, Zebra, alma, csiga, cukor, Állam".
const NAMES = ['Zebra', 'csiga', 'Állam', 'cukor', 'alma', 'Bank'];
const ALPHABETICAL = ['Állam', 'alma', 'Bank', 'cukor', 'csiga', 'Zebra'];

it('orders the secrets list alphabetically, ignoring case and accents', function () {
    $user = User::factory()->create();
    foreach (NAMES as $title) {
        Secret::factory()->for($user)->create(['title' => $title]);
    }

    $this->actingAs($user)
        ->get(route('secrets.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('secrets.data', fn ($secrets) => collect($secrets)->pluck('title')->all() === ALPHABETICAL)
        );
});

it('orders the categories list and the category options alphabetically', function () {
    $user = User::factory()->create();
    foreach (NAMES as $name) {
        Category::factory()->for($user)->create(['name' => $name]);
    }

    $this->actingAs($user)
        ->get(route('categories.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('categories.data', fn ($categories) => collect($categories)->pluck('name')->all() === ALPHABETICAL)
        );

    $this->actingAs($user)
        ->get(route('secrets.create'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('categories', fn ($categories) => collect($categories)->pluck('name')->all() === ALPHABETICAL)
        );
});

it('orders the secrets of an opened category alphabetically', function () {
    $category = Category::factory()->create();
    foreach (NAMES as $title) {
        Secret::factory()->inCategory($category)->create(['title' => $title]);
    }

    $titles = $this->actingAs($category->user)
        ->getJson(route('categories.secrets', $category))
        ->json('secrets.*.title');

    expect($titles)->toBe(ALPHABETICAL);
});
