<?php

use App\Modules\Categories\Models\Category;
use App\Modules\Identity\Models\User;
use App\Modules\Secrets\Encryption\SecretsEncrypter;
use App\Modules\Secrets\Models\Secret;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('creates secrets owned by a user with the factory', function () {
    $user = User::factory()->create();

    $secret = Secret::factory()->for($user)->create();

    expect($secret->user->is($user))->toBeTrue()
        ->and($secret->category)->toBeNull();
});

it('puts a secret into a category of the same user', function () {
    $category = Category::factory()->create();

    $secret = Secret::factory()->inCategory($category)->create();

    expect($secret->category->is($category))->toBeTrue()
        ->and($secret->user_id)->toBe($category->user_id);
});

it('stores the sensitive fields encrypted', function () {
    $secret = Secret::factory()->create([
        'title' => 'Gmail',
        'username' => 'anna@example.com',
        'password' => 'correct-horse-battery-staple',
        'notes' => 'Recovery code: 1234',
    ]);

    $row = DB::table('secrets')->where('id', $secret->id)->first();

    expect($row->title)->toBe('Gmail')
        ->and($row->username)->not->toContain('anna')
        ->and($row->password)->not->toContain('horse')
        ->and($row->notes)->not->toContain('1234')
        ->and(app(SecretsEncrypter::class)->decryptString($row->password))->toBe('correct-horse-battery-staple')
        ->and($secret->fresh()->password)->toBe('correct-horse-battery-staple');
});

it('encrypts the same password differently every time', function () {
    $first = Secret::factory()->create(['password' => 'same-password']);
    $second = Secret::factory()->create(['password' => 'same-password']);

    $stored = DB::table('secrets')->whereIn('id', [$first->id, $second->id])->pluck('password');

    expect($stored[0])->not->toBe($stored[1]);
});

it('hides the sensitive fields when the model is serialized', function () {
    $secret = Secret::factory()->create();

    expect($secret->toArray())
        ->toHaveKey('title')
        ->not->toHaveKeys(['username', 'password', 'notes']);
});

it('does not allow the owner or the category to be mass assigned', function () {
    $secret = new Secret(['title' => 'Gmail', 'user_id' => 1, 'category_id' => 1]);

    expect($secret->title)->toBe('Gmail')
        ->and($secret->user_id)->toBeNull()
        ->and($secret->category_id)->toBeNull();
});

it('allows a secret without username and notes', function () {
    $secret = Secret::factory()->create(['username' => null, 'notes' => null]);

    expect($secret->fresh())
        ->username->toBeNull()
        ->notes->toBeNull();
});

it('requires a password', function () {
    Secret::factory()->create(['password' => null]);
})->throws(QueryException::class);

it('rejects a category of another user in the database', function () {
    $category = Category::factory()->create();

    Secret::factory()->create(['category_id' => $category->id]);
})->throws(QueryException::class, 'secrets_category_id_user_id_foreign');

it('rejects moving a secret into a category of another user in the database', function () {
    $secret = Secret::factory()->create();
    $category = Category::factory()->create();

    $secret->category()->associate($category)->save();
})->throws(QueryException::class, 'secrets_category_id_user_id_foreign');

it('keeps the secrets and their owner when their category is deleted', function () {
    $category = Category::factory()->create();
    $secret = Secret::factory()->inCategory($category)->create();

    $category->delete();

    expect($secret->fresh())
        ->not->toBeNull()
        ->category_id->toBeNull()
        ->user_id->toBe($category->user_id);
});

it('deletes the secrets together with their user', function () {
    $user = User::factory()->create();
    Secret::factory(2)->for($user)->create();
    $other = Secret::factory()->create();

    $user->delete();

    expect(Secret::count())->toBe(1)
        ->and(Secret::first()->is($other))->toBeTrue();
});

it('seeds secrets in the categories of the test user and without a category', function () {
    $this->seed();

    $user = User::where('email', 'test@example.com')->sole();

    expect(Secret::whereBelongsTo($user)->whereNotNull('category_id')->count())->toBe(50)
        ->and(Secret::whereBelongsTo($user)->whereNull('category_id')->count())->toBe(5)
        ->and(Secret::whereHas('category', fn ($query) => $query->where('user_id', '!=', $user->id))->count())->toBe(0);
});
