<?php

namespace App\Modules\Secrets\Encryption;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Like Laravel's `encrypted` cast, but with SECRETS_KEY instead of APP_KEY.
 *
 * @implements CastsAttributes<string|null, string|null>
 */
class EncryptedWithSecretsKey implements CastsAttributes
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value === null ? null : app(SecretsEncrypter::class)->decryptString((string) $value);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value === null ? null : app(SecretsEncrypter::class)->encryptString((string) $value);
    }
}
