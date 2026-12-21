<?php

use App\Modules\Categories\Models\Category;
use App\Modules\Identity\Models\User;
use App\Modules\Secrets\Models\Secret;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

it('returns every field of the secrets in a category, in alphabetical order', function () {
    $category = Category::factory()->create();
    $b = Secret::factory()->inCategory($category)->create([
        'title' => 'Bank', 'username' => 'anna', 'password' => 'p4ss-bank', 'notes' => 'PIN on paper',
    ]);
    $a = Secret::factory()->inCategory($category)->create([
        'title' => 'Amazon', 'username' => null, 'password' => 'p4ss-amazon', 'notes' => null,
    ]);
    Secret::factory()->for($category->user)->create(['title' => 'Not in it']);

    $this->actingAs($category->user)
        ->getJson(route('categories.secrets', $category))
        ->assertOk()
        ->assertExactJson(['secrets' => [
            ['id' => $a->id, 'title' => 'Amazon', 'username' => null, 'password' => 'p4ss-amazon', 'notes' => null],
            ['id' => $b->id, 'title' => 'Bank', 'username' => 'anna', 'password' => 'p4ss-bank', 'notes' => 'PIN on paper'],
        ]]);
});

it('returns the secrets without a category, only of the user', function () {
    $user = User::factory()->create();
    $loose = Secret::factory()->for($user)->create(['title' => 'Loose']);
    Secret::factory()->for($user)->inCategory(Category::factory()->for($user)->create())->create();
    Secret::factory()->create(['title' => 'Of another user']);

    $this->actingAs($user)
        ->getJson(route('secrets.without-category'))
        ->assertOk()
        ->assertJsonCount(1, 'secrets')
        ->assertJsonPath('secrets.0.id', $loose->id);
});

it('forbids the secrets of the category of another user', function () {
    $category = Category::factory()->create();
    Secret::factory()->inCategory($category)->create();

    $this->actingAs(User::factory()->create())
        ->getJson(route('categories.secrets', $category))
        ->assertForbidden()
        ->assertJsonMissingPath('secrets');
});

it('answers 401 to guests instead of redirecting', function (string $route) {
    $category = Category::factory()->create();

    $this->getJson(route($route, $route === 'categories.secrets' ? $category : []))
        ->assertUnauthorized();
})->with(['categories.secrets', 'secrets.without-category', 'secrets.counts']);

it('may not be stored by the browser', function (string $route) {
    $category = Category::factory()->create();

    $response = $this->actingAs($category->user)
        ->getJson(route($route, $route === 'categories.secrets' ? $category : []));

    expect($response->headers->get('Cache-Control'))->toContain('no-store')->toContain('private');
})->with(['categories.secrets', 'secrets.without-category', 'secrets.counts']);

it('counts the secrets of the user by category', function () {
    $user = User::factory()->create();
    $mail = Category::factory()->for($user)->create();
    $bank = Category::factory()->for($user)->create();
    Category::factory()->for($user)->create();
    Secret::factory()->for($user)->inCategory($mail)->count(2)->create();
    Secret::factory()->for($user)->inCategory($bank)->create();
    Secret::factory()->for($user)->count(3)->create();
    Secret::factory()->create();

    $this->actingAs($user)
        ->getJson(route('secrets.counts'))
        ->assertOk()
        ->assertExactJson([
            'categories' => [(string) $mail->id => 2, (string) $bank->id => 1],
            'none' => 3,
        ]);
});

it('sends the counts as an object when there are none', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('secrets.counts'))
        ->assertOk()
        ->assertContent('{"categories":{},"none":0}');
});

it('never puts passwords in the categories page props', function () {
    $category = Category::factory()->create();
    Secret::factory()->inCategory($category)->create(['password' => 'p4ss-never-in-props']);

    $response = $this->actingAs($category->user)->get(route('categories.index'));

    $response->assertInertia(fn (Assert $page) => $page->component('Categories/Index'));
    expect($response->getContent())->not->toContain('p4ss-never-in-props');
});

it('selects the category given when creating a secret from it', function () {
    $category = Category::factory()->create();

    $this->actingAs($category->user)
        ->get(route('secrets.create', ['category' => $category->id]))
        ->assertInertia(fn (Assert $page) => $page->where('selectedCategoryId', $category->id));
});

it('ignores the category of another user when creating a secret', function () {
    $category = Category::factory()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('secrets.create', ['category' => $category->id]))
        ->assertInertia(fn (Assert $page) => $page->where('selectedCategoryId', null));
});

it('returns to the categories page after deleting a secret there', function () {
    $secret = Secret::factory()->create();

    $this->actingAs($secret->user)
        ->delete(route('secrets.destroy', $secret).'?from=categories&page=2&search=mail')
        ->assertRedirect(route('categories.index', ['page' => 2, 'search' => 'mail']))
        ->assertSessionHas('status', 'Secret deleted.');

    expect(Secret::count())->toBe(0);
});
