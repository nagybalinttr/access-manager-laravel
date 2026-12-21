<?php

use App\Modules\LegacyImport\Exceptions\LegacyDataException;
use App\Modules\LegacyImport\Mapping\SecretFieldsMapper;

function field(string $name, string $value, string $type = 'text'): array
{
    return ['name' => $name, 'type' => $type, 'value' => $value];
}

it('maps the password, the username, and the other fields', function () {
    $mapped = (new SecretFieldsMapper)->map([
        field('IP', '10.0.0.1'),
        field('felhasználó név', 'admin'),
        field('jelszó', 'p4ss', 'password'),
        field('port', '22'),
    ], 'Only from the school network.');

    expect($mapped)->toBe([
        'username' => 'admin',
        'password' => 'p4ss',
        'notes' => "IP: 10.0.0.1\nport: 22\n\nOnly from the school network.",
    ]);
});

it('prefers a user name field to an email field', function () {
    $mapped = (new SecretFieldsMapper)->map([
        field('email cím', 'me@example.com'),
        field('Username', 'me'),
        field('password', 'p4ss', 'password'),
    ], '');

    expect($mapped['username'])->toBe('me')
        ->and($mapped['notes'])->toBe('email cím: me@example.com');
});

it('uses an email field as the username when there is no user name field', function () {
    $mapped = (new SecretFieldsMapper)->map([
        field('E-mail', 'me@example.com'),
        field('password', 'p4ss', 'password'),
    ], '');

    expect($mapped)->toBe(['username' => 'me@example.com', 'password' => 'p4ss', 'notes' => null]);
});

it('leaves out empty fields', function () {
    $mapped = (new SecretFieldsMapper)->map([
        field('username', ''),
        field('PIN', '  '),
        field('password', '', 'password'),
        field('password 2', 'second', 'password'),
    ], '');

    expect($mapped)->toBe(['username' => null, 'password' => 'second', 'notes' => null]);
});

it('keeps a second password field in the notes', function () {
    $mapped = (new SecretFieldsMapper)->map([
        field('password', 'first', 'password'),
        field('recovery password', 'second', 'password'),
    ], '');

    expect($mapped['password'])->toBe('first')
        ->and($mapped['notes'])->toBe('recovery password: second');
});

it('rejects a secret without a password', function () {
    (new SecretFieldsMapper)->map([field('username', 'admin')], 'note');
})->throws(LegacyDataException::class, 'no password field.');

it('rejects values over the limits of the secret form instead of cutting them', function (array $fields, string $comment, string $message) {
    expect(fn () => (new SecretFieldsMapper)->map($fields, $comment))
        ->toThrow(LegacyDataException::class, $message);
})->with([
    'password' => [[field('password', str_repeat('x', 256), 'password')], '', 'password longer than 255 characters.'],
    'username' => [[field('user', str_repeat('x', 256)), field('password', 'p', 'password')], '', 'username longer than 255 characters.'],
    'notes' => [[field('password', 'p', 'password')], str_repeat('x', 5001), 'notes longer than 5000 characters.'],
]);

it('accepts values at the limits', function () {
    $mapped = (new SecretFieldsMapper)->map([
        field('user', str_repeat('ű', 255)),
        field('password', str_repeat('ő', 255), 'password'),
    ], str_repeat('é', 5000));

    expect(mb_strlen((string) $mapped['notes']))->toBe(5000);
});
