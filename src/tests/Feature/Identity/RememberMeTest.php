<?php

use App\Modules\Identity\Models\User;
use Illuminate\Auth\SessionGuard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;

uses(RefreshDatabase::class);

/**
 * The name of the "remember me" cookie of the web guard.
 */
function rememberCookieName(): string
{
    /** @var SessionGuard $guard */
    $guard = Auth::guard('web');

    return $guard->getRecallerName();
}

it('ignores a manually sent remember flag on login', function () {
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
        'remember' => '1',
    ]);

    $response->assertRedirect('/categories');
    $response->assertCookieMissing(rememberCookieName());
    $this->assertAuthenticatedAs($user);
});

it('ignores a remember flag sent as JSON or in the query string', function () {
    $user = User::factory()->create();

    $this->postJson(route('login.store').'?remember=1', [
        'email' => $user->email,
        'password' => 'password',
        'remember' => true,
    ])->assertCookieMissing(rememberCookieName());
});

it('ignores a manually sent remember flag on registration', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password-123',
        'password_confirmation' => 'password-123',
        'remember' => '1',
    ]);

    $response->assertCookieMissing(rememberCookieName());
    expect(User::where('email', 'test@example.com')->value('remember_token'))->toBeNull();
});
