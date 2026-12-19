<?php

use App\Modules\Identity\Fortify\PasswordResetLinkResponse;
use App\Modules\Identity\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

it('renders the forgot password page', function () {
    $this->get(route('password.request'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Identity/ForgotPassword'));
});

it('sends a reset link to the user', function () {
    Notification::fake();
    $user = User::factory()->create();

    $this->post(route('password.email'), ['email' => $user->email])
        ->assertSessionHas('status', PasswordResetLinkResponse::MESSAGE);

    Notification::assertSentTo($user, ResetPassword::class);
});

it('does not reveal whether an email is registered', function () {
    Notification::fake();
    $user = User::factory()->create();

    // Each response is checked right after its request: assertSessionHas()
    // reads the current session, not the session of an earlier response.
    foreach ([$user->email, 'nobody@example.com'] as $email) {
        $this->from(route('password.request'))->post(route('password.email'), ['email' => $email])
            ->assertRedirect(route('password.request'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', PasswordResetLinkResponse::MESSAGE);
    }
    Notification::assertCount(1);
});

it('does not reveal a throttled reset link either', function () {
    Notification::fake();
    $user = User::factory()->create();

    $this->post(route('password.email'), ['email' => $user->email]);

    // The broker sends one link per minute and email; the second request is throttled.
    $this->post(route('password.email'), ['email' => $user->email])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status', PasswordResetLinkResponse::MESSAGE);
    Notification::assertSentToTimes($user, ResetPassword::class, 1);
});

it('still validates the email format', function () {
    $this->post(route('password.email'), ['email' => 'not-an-email'])
        ->assertSessionHasErrors('email');
});

it('renders the reset password page with the token and email', function () {
    $this->get(route('password.reset', ['token' => 'some-token', 'email' => 'user@example.com']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Identity/ResetPassword')
            ->where('token', 'some-token')
            ->where('email', 'user@example.com')
        );
});

it('resets the password with a valid token', function () {
    Notification::fake();
    $user = User::factory()->create();

    $this->post(route('password.email'), ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user) {
        $this->post(route('password.update'), [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'a-new-strong-password',
            'password_confirmation' => 'a-new-strong-password',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('status');

        return true;
    });

    expect(Hash::check('a-new-strong-password', $user->fresh()->password))->toBeTrue();
});

it('rejects an invalid token', function () {
    $user = User::factory()->create();

    $this->post(route('password.update'), [
        'token' => 'invalid-token',
        'email' => $user->email,
        'password' => 'a-new-strong-password',
        'password_confirmation' => 'a-new-strong-password',
    ])->assertSessionHasErrors('email');

    expect(Hash::check('password', $user->fresh()->password))->toBeTrue();
});
