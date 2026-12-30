<?php

use App\Modules\Categories\Models\Category;
use App\Modules\Identity\Models\User;
use App\Modules\Secrets\Models\Secret;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('deletes the selected secrets', function () {
    $user = User::factory()->create();
    [$first, $second, $kept] = Secret::factory(3)->for($user)->create();

    $this->actingAs($user)
        ->delete(route('secrets.destroy-many'), ['ids' => [$first->id, $second->id]])
        ->assertRedirect(route('secrets.index'))
        ->assertSessionHas('status', '2 secrets deleted.');

    expect(Secret::pluck('id')->all())->toBe([$kept->id]);
});

it('says "1 secret" for one secret', function () {
    $secret = Secret::factory()->create();

    $this->actingAs($secret->user)
        ->delete(route('secrets.destroy-many'), ['ids' => [$secret->id]])
        ->assertSessionHas('status', '1 secret deleted.');
});

it('returns to the list with the same filters', function () {
    $category = Category::factory()->create();
    $secret = Secret::factory()->inCategory($category)->create();

    $this->actingAs($category->user)
        ->delete(route('secrets.destroy-many'), [
            'ids' => [$secret->id],
            'search' => 'mail',
            'category' => (string) $category->id,
        ])
        ->assertRedirect(route('secrets.index', ['search' => 'mail', 'category' => $category->id]));
});

it('deletes nothing when a secret of another user is selected', function () {
    $user = User::factory()->create();
    $mine = Secret::factory()->for($user)->create();
    $theirs = Secret::factory()->create();

    $this->actingAs($user)
        ->delete(route('secrets.destroy-many'), ['ids' => [$mine->id, $theirs->id]])
        ->assertForbidden();

    expect(Secret::count())->toBe(2);
});

it('deletes nothing when a selected secret does not exist', function () {
    $secret = Secret::factory()->create();

    $this->actingAs($secret->user)
        ->delete(route('secrets.destroy-many'), ['ids' => [$secret->id, $secret->id + 1000]])
        ->assertForbidden();

    expect(Secret::count())->toBe(1);
});

it('validates the selection', function (mixed $ids) {
    $secret = Secret::factory()->create();

    $this->actingAs($secret->user)
        ->delete(route('secrets.destroy-many'), ['ids' => $ids])
        ->assertSessionHasErrors();

    expect(Secret::count())->toBe(1);
})->with([
    'missing' => [null],
    'empty' => [[]],
    'not a list' => ['1'],
    'not a number' => [['abc']],
    'zero' => [[0]],
    'duplicate' => [[1, 1]],
    'more than 100' => [range(1, 101)],
]);

it('redirects guests to the login page', function () {
    $secret = Secret::factory()->create();

    $this->delete(route('secrets.destroy-many'), ['ids' => [$secret->id]])
        ->assertRedirect(route('login'));

    expect(Secret::count())->toBe(1);
});
