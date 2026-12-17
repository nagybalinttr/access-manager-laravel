<?php

use App\Modules\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Keeps Retry-After at exactly 60 seconds.
    $this->freezeTime();
});

const TOO_MANY_ATTEMPTS = 'Too many attempts. Please try again in 60 seconds.';

dataset('guest forms', [
    'login' => ['login', 'login.store', ['email' => 'someone@example.com', 'password' => 'wrong']],
    'registration' => ['register', 'register.store', ['name' => 'Test', 'email' => 'not-an-email']],
    'forgot password' => ['password.request', 'password.email', ['email' => 'someone@example.com']],
    'reset password' => ['password.request', 'password.update', ['token' => 'invalid', 'email' => 'someone@example.com']],
]);

it('allows five attempts per minute on a guest form', function (string $page, string $action, array $data) {
    foreach (range(1, 5) as $attempt) {
        $this->from(route($page))->post(route($action), $data)
            ->assertSessionDoesntHaveErrors(['email' => TOO_MANY_ATTEMPTS]);
    }

    $this->from(route($page))->post(route($action), $data)
        ->assertRedirect(route($page))
        ->assertSessionHasErrors(['email' => TOO_MANY_ATTEMPTS]);
})->with('guest forms');

it('limits each IP address separately', function () {
    foreach (range(1, 6) as $attempt) {
        $this->post(route('password.email'), ['email' => 'someone@example.com']);
    }

    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2'])
        ->post(route('password.email'), ['email' => 'someone@example.com'])
        ->assertSessionDoesntHaveErrors(['email' => TOO_MANY_ATTEMPTS]);
});

it('allows five password change attempts per minute', function () {
    $user = User::factory()->create();
    $data = ['current_password' => 'wrong', 'password' => 'new-password-123', 'password_confirmation' => 'new-password-123'];

    foreach (range(1, 5) as $attempt) {
        $this->actingAs($user)->from(route('profile.edit'))->put(route('user-password.update'), $data)
            ->assertSessionHasErrorsIn('updatePassword', ['current_password' => 'The provided password does not match your current password.']);
    }

    $this->actingAs($user)->from(route('profile.edit'))->put(route('user-password.update'), $data)
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHasErrorsIn('updatePassword', ['current_password' => TOO_MANY_ATTEMPTS]);
});

it('does not limit the pages of the forms', function () {
    foreach (range(1, 10) as $attempt) {
        $this->get(route('register'))->assertOk();
    }
});
