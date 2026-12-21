<?php

namespace App\Modules\Secrets\Encryption;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Encryption\Encrypter;
use Illuminate\Encryption\MissingAppKeyException;
use Illuminate\Support\Str;

/**
 * Encrypts the sensitive fields of secrets with SECRETS_KEY (D5), kept
 * separate from APP_KEY, which protects sessions, cookies, and signed URLs.
 * Values encrypted with a previous key (SECRETS_PREVIOUS_KEYS) can still be
 * decrypted; `secrets:reencrypt` moves them to the current key.
 */
class SecretsEncrypter extends Encrypter
{
    /**
     * @param  array{key: ?string, previous_keys: list<string>, cipher: string}  $config
     */
    public static function fromConfig(#[\SensitiveParameter] array $config): self
    {
        if (blank($config['key'])) {
            throw new MissingAppKeyException('No secrets encryption key has been specified (SECRETS_KEY).');
        }

        return (new self(self::parseKey($config['key']), $config['cipher']))
            ->previousKeys(array_map(self::parseKey(...), $config['previous_keys']));
    }

    /**
     * Whether the value can be decrypted with the current key, without
     * falling back to a previous key.
     */
    public function usesCurrentKey(string $payload): bool
    {
        try {
            (new Encrypter($this->getKey(), $this->cipher))->decryptString($payload);

            return true;
        } catch (DecryptException) {
            return false;
        }
    }

    private static function parseKey(#[\SensitiveParameter] string $key): string
    {
        return Str::startsWith($key, 'base64:') ? (string) base64_decode(Str::after($key, 'base64:'), true) : $key;
    }
}
