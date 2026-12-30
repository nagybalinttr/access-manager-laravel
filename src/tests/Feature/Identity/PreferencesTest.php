<?php

use App\Modules\Categories\Models\Category;
use App\Modules\Identity\Models\User;
use App\Modules\Secrets\Models\Secret;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

it('shows 10 items per page by default', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('profile.edit'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('profile.per_page', 10)
            ->where('perPageOptions', [10, 25, 50, 100])
        );

    expect($user->fresh()->per_page)->toBe(10);
});

it('saves the items per page', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('profile.edit'))
        ->put(route('profile.preferences.update'), ['per_page' => 25])
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHas('status', 'preferences-updated');

    expect($user->fresh()->per_page)->toBe(25);
});

it('rejects other values', function (mixed $value) {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('profile.edit'))
        ->put(route('profile.preferences.update'), ['per_page' => $value])
        ->assertSessionHasErrors('per_page');

    expect($user->fresh()->per_page)->toBe(10);
})->with([[null], [0], [30], [1000], ['abc']]);

it('changes only the preferences of the logged-in user', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    $this->actingAs($user)
        ->put(route('profile.preferences.update'), ['per_page' => 50, 'user_id' => $other->id]);

    expect($user->fresh()->per_page)->toBe(50)
        ->and($other->fresh()->per_page)->toBe(10);
});

it('redirects guests to the login page', function () {
    $this->put(route('profile.preferences.update'), ['per_page' => 25])
        ->assertRedirect(route('login'));
});

it('pages the secrets list by the chosen number', function () {
    $user = User::factory()->create(['per_page' => 25]);
    Secret::factory(30)->for($user)->create();

    $this->actingAs($user)
        ->get(route('secrets.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('secrets.data', 25)
            ->where('secrets.per_page', 25)
            ->where('secrets.last_page', 2)
        );
});

it('pages the categories list by the chosen number', function () {
    $user = User::factory()->create(['per_page' => 25]);
    Category::factory(30)->for($user)->sequence(fn ($sequence) => ['name' => "Category {$sequence->index}"])->create();

    $this->actingAs($user)
        ->get(route('categories.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('categories.data', 25)
            ->where('categories.last_page', 2)
        );
});
