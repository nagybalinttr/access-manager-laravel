<?php

namespace App\Modules\LegacyImport\Encryption;

use App\Modules\LegacyImport\Exceptions\LegacyDataException;
use JsonException;
use SensitiveParameter;

/**
 * Reads the encrypted fields of the legacy application
 * (application/helpers/crypt.php and models/password.php there).
 *
 * Legacy format: base64(iv . ciphertext), mcrypt RIJNDAEL_128 in CBC mode
 * with a 32-byte key, which is AES-256-CBC; the plaintext was padded with
 * zero bytes and there is no MAC. A wrong key therefore does not fail: it
 * gives random bytes, which are caught when they are not valid JSON.
 */
class LegacyDecrypter
{
    private const CIPHER = 'aes-256-cbc';

    private const BLOCK_SIZE = 16;

    public function __construct(#[SensitiveParameter] private readonly string $key)
    {
        if (strlen($key) !== 32) {
            throw new LegacyDataException('The legacy key must be 32 bytes long.');
        }
    }

    /**
     * @param  array{secret_key?: mixed}  $config
     */
    public static function fromConfig(#[SensitiveParameter] array $config): self
    {
        $hex = $config['secret_key'] ?? null;

        if (! is_string($hex) || preg_match('/\A[0-9a-fA-F]{64}\z/', $hex) !== 1) {
            throw new LegacyDataException('LEGACY_SECRET_KEY must be 64 hexadecimal characters.');
        }

        return new self((string) hex2bin($hex));
    }

    /**
     * Decrypts one legacy value.
     */
    public function decrypt(string $payload): string
    {
        $data = base64_decode($payload, true);

        if ($data === false || strlen($data) < 2 * self::BLOCK_SIZE || strlen($data) % self::BLOCK_SIZE !== 0) {
            throw new LegacyDataException('The value is not in the legacy encrypted format.');
        }

        $plaintext = openssl_decrypt(
            substr($data, self::BLOCK_SIZE),
            self::CIPHER,
            $this->key,
            OPENSSL_RAW_DATA | OPENSSL_ZERO_PADDING,
            substr($data, 0, self::BLOCK_SIZE),
        );

        if ($plaintext === false) {
            throw new LegacyDataException('The value cannot be decrypted.');
        }

        return rtrim($plaintext, "\0");
    }

    /**
     * Decrypts the free-form fields of a legacy secret (`passwords.fields`
     * and `passwords.value`) into a list of name, type, and value.
     *
     * The legacy app stored the field names and, in reverse order, the
     * type and value of each field as two JSON arrays, every text passed
     * through htmlentities().
     *
     * @return list<array{name: string, type: string, value: string}>
     */
    public function decryptFields(string $fieldsPayload, string $valuesPayload): array
    {
        $names = $this->decryptJson($fieldsPayload);
        $values = array_reverse($this->decryptJson($valuesPayload));

        if (! array_is_list($names) || ! array_is_list($values) || count($names) !== count($values)) {
            throw new LegacyDataException('The field names and values do not match.');
        }

        $fields = [];

        foreach ($names as $i => $name) {
            $value = $values[$i];

            if (! is_string($name) || ! is_array($value) || ! is_string($value['type'] ?? null) || ! is_string($value['value'] ?? null)) {
                throw new LegacyDataException('A field has an unexpected structure.');
            }

            $fields[] = [
                'name' => self::decodeText($name),
                'type' => self::decodeText($value['type']),
                'value' => self::decodeText($value['value']),
            ];
        }

        return $fields;
    }

    /**
     * Reverses the htmlentities() call the legacy app applied to every
     * stored text (titles, comments, field names and values).
     */
    public static function decodeText(string $text): string
    {
        return html_entity_decode($text, ENT_QUOTES | ENT_HTML401, 'UTF-8');
    }

    /**
     * @return array<mixed>
     */
    private function decryptJson(string $payload): array
    {
        try {
            $decoded = json_decode($this->decrypt($payload), true, 8, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new LegacyDataException('The decrypted value is not valid JSON: wrong LEGACY_SECRET_KEY or damaged data.');
        }

        if (! is_array($decoded)) {
            throw new LegacyDataException('The decrypted value is not a JSON array.');
        }

        return $decoded;
    }
}
