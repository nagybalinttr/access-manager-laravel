<?php

use App\Modules\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Password;
use Illuminate\Testing\TestResponse;

uses(RefreshDatabase::class);

/**
 * Register with the given password and return the response.
 */
function registerWithPassword(string $password): TestResponse
{
    return test()->post(route('register.store'), [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => $password,
        'password_confirmation' => $password,
    ]);
}

it('requires at least 8 characters', function () {
    registerWithPassword('7-chars')->assertSessionHasErrors([
        'password' => 'The password field must be at least 8 characters.',
    ]);

    registerWithPassword('8-chars!')->assertSessionHasNoErrors();
});

it('accepts a password of exactly 72 bytes', function () {
    registerWithPassword(str_repeat('a', 72))->assertSessionHasNoErrors();
});

it('rejects a password longer than 72 bytes', function (string $password) {
    registerWithPassword($password)->assertSessionHasErrors([
        'password' => 'The password field must not be longer than 72 bytes (letters with accents and emoji count as more than one).',
    ]);
})->with([
    '73 ASCII characters' => str_repeat('a', 73),
    '37 accented letters (74 bytes)' => str_repeat('é', 37),
]);

it('applies the rules to password changes', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->put(route('user-password.update'), [
        'current_password' => 'password',
        'password' => '7-chars',
        'password_confirmation' => '7-chars',
    ])->assertSessionHasErrorsIn('updatePassword', 'password');
});

it('applies the rules to password resets', function () {
    $user = User::factory()->create();

    $this->post(route('password.update'), [
        'token' => Password::broker()->createToken($user),
        'email' => $user->email,
        'password' => str_repeat('é', 37),
        'password_confirmation' => str_repeat('é', 37),
    ])->assertSessionHasErrors('password');
});
