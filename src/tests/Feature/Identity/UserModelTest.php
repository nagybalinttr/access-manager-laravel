<?php

use App\Modules\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('creates users with the factory', function () {
    $user = User::factory()->create();

    expect($user)->toBeInstanceOf(User::class)
        ->and(User::count())->toBe(1);
});

it('uses the identity user model for authentication', function () {
    expect(config('auth.providers.users.model'))->toBe(User::class);
});
