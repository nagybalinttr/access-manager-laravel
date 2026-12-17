<?php

use App\Modules\Secrets\Models\Secret;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;

uses(RefreshDatabase::class);

/**
 * Assert that the response carries every security header.
 */
function assertSecurityHeaders(TestResponse $response): void
{
    $response->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('Content-Security-Policy', "frame-ancestors 'none'")
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'same-origin');
}

it('sends the security headers on public pages', function (string $uri) {
    assertSecurityHeaders($this->get($uri));
})->with([
    'welcome page' => '/',
    'login page' => '/login',
    'redirect to login' => '/secrets',
    'page not found' => '/does-not-exist',
    'health check' => '/up',
]);

it('sends the security headers on a secret page', function () {
    $secret = Secret::factory()->create();

    assertSecurityHeaders($this->actingAs($secret->user)->get(route('secrets.show', $secret))->assertOk());
});
