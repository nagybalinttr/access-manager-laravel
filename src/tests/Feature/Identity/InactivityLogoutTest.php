<?php

use App\Modules\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;

uses(RefreshDatabase::class);

/**
 * Send the request like a returning browser: only the session cookie is
 * kept, nothing from the previous request stays in memory.
 */
function visitWithSession(string $uri, string $sessionId): TestResponse
{
    app('auth')->forgetGuards();
    app('session')->forgetDrivers();
    app()->forgetInstance('session.store');

    return test()->withCookie(config('session.cookie'), $sessionId)->get($uri);
}

it('keeps the session for 15 minutes of inactivity', function () {
    expect(config('session.lifetime'))->toBe(15)
        ->and(config('session.expire_on_close'))->toBeFalse();
});

it('logs the user out after 15 minutes of inactivity', function () {
    config(['session.driver' => 'database']);
    $user = User::factory()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);
    $sessionId = session()->getId();

    $this->travel(14)->minutes();
    visitWithSession(route('categories.index'), $sessionId)->assertOk();

    $this->travel(16)->minutes();
    visitWithSession(route('categories.index'), $sessionId)->assertRedirect(route('login'));
});
