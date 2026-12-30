<?php

use App\Modules\Categories\Models\Category;
use App\Modules\Identity\Models\User;
use App\Modules\Secrets\Models\Secret;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('deletes the selected categories and keeps their secrets without a category', function () {
    $user = User::factory()->create();
    [$first, $second, $kept] = Category::factory(3)->for($user)->sequence(
        ['name' => 'First'], ['name' => 'Second'], ['name' => 'Kept'],
    )->create();
    $secret = Secret::factory()->inCategory($first)->create();

    $this->actingAs($user)
        ->delete(route('categories.destroy-many'), ['ids' => [$first->id, $second->id], 'search' => 'e'])
        ->assertRedirect(route('categories.index', ['search' => 'e']))
        ->assertSessionHas('status', '2 categories deleted.');

    expect(Category::pluck('id')->all())->toBe([$kept->id])
        ->and($secret->fresh()->category_id)->toBeNull();
});

it('says "1 category" for one category', function () {
    $category = Category::factory()->create();

    $this->actingAs($category->user)
        ->delete(route('categories.destroy-many'), ['ids' => [$category->id]])
        ->assertRedirect(route('categories.index'))
        ->assertSessionHas('status', '1 category deleted.');
});

it('deletes nothing when a category of another user is selected', function () {
    $user = User::factory()->create();
    $mine = Category::factory()->for($user)->create();
    $theirs = Category::factory()->create();

    $this->actingAs($user)
        ->delete(route('categories.destroy-many'), ['ids' => [$mine->id, $theirs->id]])
        ->assertForbidden();

    expect(Category::count())->toBe(2);
});

it('validates the selection', function (mixed $ids) {
    $category = Category::factory()->create();

    $this->actingAs($category->user)
        ->delete(route('categories.destroy-many'), ['ids' => $ids])
        ->assertSessionHasErrors();

    expect(Category::count())->toBe(1);
})->with([
    'missing' => [null],
    'empty' => [[]],
    'not a number' => [['abc']],
    'duplicate' => [[1, 1]],
    'more than 100' => [range(1, 101)],
]);

it('redirects guests to the login page', function () {
    $category = Category::factory()->create();

    $this->delete(route('categories.destroy-many'), ['ids' => [$category->id]])
        ->assertRedirect(route('login'));

    expect(Category::count())->toBe(1);
});
