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

it('takes the password from a field named like a password when none has the password type', function (string $name) {
    $mapped = (new SecretFieldsMapper)->map([
        field('un', 'admin'),
        field($name, 'p4ss'),
        field('url', 'example.com'),
    ], '');

    expect($mapped)->toBe(['username' => 'admin', 'password' => 'p4ss', 'notes' => 'url: example.com']);
})->with(['jelszó', 'Jelszo', 'password', 'pw', 'PWD', 'Pin']);

it('prefers a field of the password type to a field named like a password', function () {
    $mapped = (new SecretFieldsMapper)->map([
        field('jelszó', 'old'),
        field('new', 'p4ss', 'password'),
    ], '');

    expect($mapped['password'])->toBe('p4ss')
        ->and($mapped['notes'])->toBe('jelszó: old');
});

it('does not take fields that only contain a password-like word as the password', function () {
    $mapped = (new SecretFieldsMapper)->map([
        field('pinterest', 'me'),
        field('Kotvenyszam', '12345'),
    ], 'note');

    expect($mapped)->toBe([
        'username' => null,
        'password' => null,
        'notes' => "pinterest: me\nKotvenyszam: 12345\n\nnote",
    ]);
});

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
