<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
 // ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/**
 * Forget the user, the session, and the guards the previous request left
 * in memory, as if the next request came from another browser.
 */
function forgetBrowserState(): void
{
    app('auth')->forgetGuards();
    app('session')->forgetDrivers();
    app()->forgetInstance('session.store');
}

/**
 * The next request comes from the browser that holds this session cookie.
 */
function inBrowser(string $sessionId): TestCase
{
    forgetBrowserState();

    return test()->withCookie(config('session.cookie'), $sessionId);
}

/**
 * Send the request like a returning browser: only the session cookie is
 * kept, nothing from the previous request stays in memory.
 */
function visitWithSession(string $uri, string $sessionId): TestResponse
{
    return inBrowser($sessionId)->get($uri);
}

/**
 * Encrypts like the legacy Crypt_Helper::Crypt(): mcrypt RIJNDAEL_128,
 * CBC, 32-byte key, zero padding, base64(iv . ciphertext).
 */
function legacyEncrypt(string $plaintext, string $key): string
{
    $iv = random_bytes(16);
    $padded = str_pad($plaintext, (int) ceil(strlen($plaintext) / 16) * 16, "\0");

    return base64_encode($iv.openssl_encrypt($padded, 'aes-256-cbc', $key, OPENSSL_RAW_DATA | OPENSSL_ZERO_PADDING, $iv));
}

/**
 * Stores fields like the legacy models/password.php: htmlentities() on
 * every text, values in reverse order, two encrypted JSON arrays.
 *
 * @param  list<array{name: string, type: string, value: string}>  $fields
 * @return array{string, string}
 */
function legacyFields(array $fields, string $key): array
{
    $names = array_map(fn (array $field) => htmlentities($field['name'], ENT_QUOTES), $fields);
    $values = array_map(fn (array $field) => [
        'type' => htmlentities($field['type'], ENT_QUOTES),
        'value' => htmlentities($field['value'], ENT_QUOTES),
    ], $fields);

    return [
        legacyEncrypt((string) json_encode($names), $key),
        legacyEncrypt((string) json_encode(array_reverse($values)), $key),
    ];
}
