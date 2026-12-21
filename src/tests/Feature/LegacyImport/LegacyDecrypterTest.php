<?php

use App\Modules\LegacyImport\Encryption\LegacyDecrypter;
use App\Modules\LegacyImport\Exceptions\LegacyDataException;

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

beforeEach(function () {
    $this->key = random_bytes(32);
    $this->decrypter = new LegacyDecrypter($this->key);
});

it('decrypts a value encrypted in the legacy format', function (string $plaintext) {
    expect($this->decrypter->decrypt(legacyEncrypt($plaintext, $this->key)))->toBe($plaintext);
})->with([
    'short' => 'secret',
    'exactly one block, no padding' => '0123456789abcdef',
    'multibyte' => 'Árvíztűrő tükörfúrógép',
]);

it('pairs the field names with their values and decodes the entities', function () {
    [$fields, $values] = legacyFields([
        ['name' => 'Felhasználónév', 'type' => 'text', 'value' => 'admin'],
        ['name' => 'Jelszó', 'type' => 'password', 'value' => 'p&ss<"\'>'],
        ['name' => 'Szerver', 'type' => 'text', 'value' => 'ftp.example.com'],
    ], $this->key);

    expect($this->decrypter->decryptFields($fields, $values))->toBe([
        ['name' => 'Felhasználónév', 'type' => 'text', 'value' => 'admin'],
        ['name' => 'Jelszó', 'type' => 'password', 'value' => 'p&ss<"\'>'],
        ['name' => 'Szerver', 'type' => 'text', 'value' => 'ftp.example.com'],
    ]);
});

it('decodes the entities of a stored text', function () {
    expect(LegacyDecrypter::decodeText('H&aacute;l&oacute;zati meghajt&oacute; &amp; &quot;FTP&quot; &#039;x&#039;'))
        ->toBe('Hálózati meghajtó & "FTP" \'x\'');
});

it('detects a wrong key instead of returning garbage', function () {
    [$fields, $values] = legacyFields([['name' => 'Jelszó', 'type' => 'password', 'value' => 'secret']], $this->key);

    (new LegacyDecrypter(random_bytes(32)))->decryptFields($fields, $values);
})->throws(LegacyDataException::class, 'wrong LEGACY_SECRET_KEY');

it('rejects values that are not in the legacy format', function (string $payload) {
    $this->decrypter->decrypt($payload);
})->with([
    'not base64' => '%%%',
    'only an iv' => base64_encode(random_bytes(16)),
    'not whole blocks' => base64_encode(random_bytes(40)),
])->throws(LegacyDataException::class, 'not in the legacy encrypted format');

it('rejects fields whose names and values do not match', function () {
    $fields = legacyEncrypt((string) json_encode(['Jelszó', 'Szerver']), $this->key);
    $values = legacyEncrypt((string) json_encode([['type' => 'password', 'value' => 'secret']]), $this->key);

    $this->decrypter->decryptFields($fields, $values);
})->throws(LegacyDataException::class, 'do not match');

it('reads the key from the configuration', function () {
    config(['legacy.secret_key' => bin2hex($this->key)]);

    $encrypted = legacyEncrypt('secret', $this->key);

    expect(app(LegacyDecrypter::class)->decrypt($encrypted))->toBe('secret');
});

it('rejects a missing or invalid key without showing it', function (?string $key) {
    try {
        LegacyDecrypter::fromConfig(['secret_key' => $key]);
    } catch (LegacyDataException $exception) {
        expect($exception->getMessage())
            ->toBe('LEGACY_SECRET_KEY must be 64 hexadecimal characters.')
            ->not->toContain((string) $key ?: 'unused');

        return;
    }

    $this->fail('No exception was thrown.');
})->with([
    'missing' => null,
    'too short' => str_repeat('ab', 16),
    'not hexadecimal' => str_repeat('zz', 32),
]);
