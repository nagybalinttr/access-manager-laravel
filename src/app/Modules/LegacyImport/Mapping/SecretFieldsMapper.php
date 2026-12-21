<?php

namespace App\Modules\LegacyImport\Mapping;

use App\Modules\LegacyImport\Exceptions\LegacyDataException;

/**
 * Maps the free-form fields of a legacy secret to the fixed fields of the
 * new one (D3):
 *
 * - password: the first non-empty field of type "password", else the
 *   first one named like a password ("jelszó", "pw", "PIN", ...); null
 *   when there is none;
 * - username: the first other non-empty field whose name looks like a
 *   user name, else like an email address;
 * - notes: every other non-empty field as "Name: value", then the
 *   legacy comment.
 *
 * Nothing is cut: a value over the limits of the secret form is an error.
 */
class SecretFieldsMapper
{
    /** The limits of SecretRequest. */
    public const MAX_USERNAME = 255;

    public const MAX_PASSWORD = 255;

    public const MAX_NOTES = 5000;

    private const PASSWORD_NAMES = '/jelsz|passw|^\s*(pw|pwd|pass|pin)\s*$/iu';

    private const USERNAME_NAMES = '/user|felhaszn|login|bejelentkez|account|fi[oó]k|^\s*un\s*$/iu';

    private const EMAIL_NAMES = '/e-?mail/iu';

    /**
     * @param  list<array{name: string, type: string, value: string}>  $fields
     * @return array{username: ?string, password: ?string, notes: ?string}
     */
    public function map(array $fields, string $comment): array
    {
        $fields = array_values(array_filter($fields, fn (array $field) => trim($field['value']) !== ''));

        $password = $this->take($fields, fn (array $field) => strtolower(trim($field['type'])) === 'password')
            ?? $this->take($fields, fn (array $field) => preg_match(self::PASSWORD_NAMES, $field['name']) === 1);

        $username = $this->take($fields, fn (array $field) => preg_match(self::USERNAME_NAMES, $field['name']) === 1)
            ?? $this->take($fields, fn (array $field) => preg_match(self::EMAIL_NAMES, $field['name']) === 1);

        $lines = array_map(fn (array $field) => trim($field['name']).': '.$field['value'], $fields);
        $notes = trim(implode("\n", $lines)."\n\n".trim($comment));

        $this->checkLength('username', $username, self::MAX_USERNAME);
        $this->checkLength('password', $password, self::MAX_PASSWORD);
        $this->checkLength('notes', $notes, self::MAX_NOTES);

        return [
            'username' => $username,
            'password' => $password,
            'notes' => $notes === '' ? null : $notes,
        ];
    }

    /**
     * Removes the first field that matches and returns its value.
     *
     * @param  list<array{name: string, type: string, value: string}>  $fields
     * @param  callable(array{name: string, type: string, value: string}): bool  $matches
     */
    private function take(array &$fields, callable $matches): ?string
    {
        foreach ($fields as $i => $field) {
            if ($matches($field)) {
                array_splice($fields, $i, 1);

                return $field['value'];
            }
        }

        return null;
    }

    private function checkLength(string $field, ?string $value, int $max): void
    {
        if ($value !== null && mb_strlen($value) > $max) {
            throw new LegacyDataException("{$field} longer than {$max} characters.");
        }
    }
}
