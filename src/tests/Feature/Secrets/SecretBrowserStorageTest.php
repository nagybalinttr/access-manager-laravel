<?php

use App\Modules\Identity\Models\User;
use App\Modules\Secrets\Models\Secret;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

dataset('secret pages', [
    'list' => fn (Secret $secret) => route('secrets.index'),
    'create' => fn (Secret $secret) => route('secrets.create'),
    'show' => fn (Secret $secret) => route('secrets.show', $secret),
    'edit' => fn (Secret $secret) => route('secrets.edit', $secret),
]);

it('forbids the browser to store secret pages', function (Closure $url) {
    $secret = Secret::factory()->create();

    $response = $this->actingAs($secret->user)->get($url($secret));

    $response->assertOk();
    expect($response->headers->getCacheControlDirective('no-store'))->toBeTrue()
        ->and($response->headers->getCacheControlDirective('private'))->toBeTrue();
})->with('secret pages');

it('encrypts secret pages in the browser history', function (Closure $url) {
    $secret = Secret::factory()->create();

    $page = $this->actingAs($secret->user)->get($url($secret))->inertiaPage();

    expect($page['encryptHistory'] ?? false)->toBeTrue();
})->with('secret pages');

it('clears the browser history after logout', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('logout'))->assertRedirect('/');

    $page = $this->get('/')->inertiaPage();

    expect($page['clearHistory'] ?? false)->toBeTrue();
});

it('clears the browser history on the login page', function () {
    $page = $this->get(route('login'))->inertiaPage();

    expect($page['clearHistory'] ?? false)->toBeTrue();
});
