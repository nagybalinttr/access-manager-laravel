<?php

use App\Modules\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Password;

uses(RefreshDatabase::class);

beforeEach(function () {
    // The array driver forgets sessions between requests in these tests.
    config(['session.driver' => 'database']);
});

/**
 * Log the user in from a new browser and return its session id.
 */
function logInFromNewBrowser(User $user): string
{
    forgetBrowserState();
    test()->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);

    return session()->getId();
}

it('logs out the other sessions after a password change', function () {
    $user = User::factory()->create();
    $laptop = logInFromNewBrowser($user);
    $phone = logInFromNewBrowser($user);
    visitWithSession(route('categories.index'), $phone)->assertOk();

    inBrowser($laptop)->put(route('user-password.update'), [
        'current_password' => 'password',
        'password' => 'new-password-123',
        'password_confirmation' => 'new-password-123',
    ])->assertSessionHasNoErrors();

    visitWithSession(route('categories.index'), $phone)->assertRedirect(route('login'));
    visitWithSession(route('categories.index'), $laptop)->assertOk();
});

it('logs out every session after a password reset', function () {
    $user = User::factory()->create();
    $phone = logInFromNewBrowser($user);
    $token = Password::broker()->createToken($user);

    forgetBrowserState();
    $this->post(route('password.update'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'new-password-123',
        'password_confirmation' => 'new-password-123',
    ])->assertSessionHasNoErrors();

    visitWithSession(route('categories.index'), $phone)->assertRedirect(route('login'));
});
