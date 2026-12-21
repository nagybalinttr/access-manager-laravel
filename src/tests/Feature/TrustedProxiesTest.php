<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// What the app sees behind Cloudflare and the Synology reverse proxy
// (config/trustedproxy.php). 172.18.0.1 is a Docker gateway (the Synology
// proxy as the app sees it), 173.245.48.1 a Cloudflare address,
// 203.0.113.x / 198.51.100.x client addresses (documentation ranges).

beforeEach(function () {
    Route::get('/_test/request', fn (Request $request) => [
        'ip' => $request->ip(),
        'secure' => $request->isSecure(),
        'host' => $request->getHost(),
        'port' => $request->getPort(),
    ]);
});

function requestThrough(string $remoteAddress, array $headers, string $host = 'localhost'): array
{
    return test()->withServerVariables(['REMOTE_ADDR' => $remoteAddress])
        ->withHeaders($headers)
        ->get("http://{$host}/_test/request")
        ->assertOk()
        ->json();
}

it('takes the client IP and HTTPS from Cloudflare and the Synology proxy', function () {
    expect(requestThrough('172.18.0.1', [
        'X-Forwarded-For' => '203.0.113.5, 173.245.48.1',
        'X-Forwarded-Proto' => 'https',
    ]))->toMatchArray(['ip' => '203.0.113.5', 'secure' => true]);
});

it('ignores an X-Forwarded-For sent by the client through Cloudflare', function () {
    // The client sent "198.51.100.66"; Cloudflare appended the real address.
    expect(requestThrough('172.18.0.1', [
        'X-Forwarded-For' => '198.51.100.66, 203.0.113.5, 173.245.48.1',
    ]))->toMatchArray(['ip' => '203.0.113.5']);
});

it('takes the real address of a client that bypasses Cloudflare', function () {
    expect(requestThrough('172.18.0.1', [
        'X-Forwarded-For' => '198.51.100.66, 203.0.113.9',
    ]))->toMatchArray(['ip' => '203.0.113.9']);
});

it('does not trust the headers of an untrusted address', function () {
    expect(requestThrough('203.0.113.7', [
        'X-Forwarded-For' => '198.51.100.66',
        'X-Forwarded-Proto' => 'https',
    ]))->toMatchArray(['ip' => '203.0.113.7', 'secure' => false]);
});

it('does not trust a LAN address as a proxy', function () {
    expect(requestThrough('192.168.1.20', [
        'X-Forwarded-For' => '198.51.100.66',
    ]))->toMatchArray(['ip' => '192.168.1.20']);
});

it('takes the host and port from the Host header, not from the proxy headers', function () {
    expect(requestThrough('172.18.0.1', [
        'X-Forwarded-Proto' => 'https',
        'X-Forwarded-Host' => 'evil.example.test',
        'X-Forwarded-Port' => '8443',
    ], 'access.example.test'))->toMatchArray(['host' => 'access.example.test', 'port' => 443]);
});
