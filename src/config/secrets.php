<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Secrets encryption key
    |--------------------------------------------------------------------------
    |
    | The sensitive fields of secrets (username, password, notes) are
    | encrypted with this key, not with APP_KEY (D5). Generate one with
    | `php artisan key:generate --show`.
    |
    | To change the key: move the current key to SECRETS_PREVIOUS_KEYS, set
    | a new SECRETS_KEY, run `php artisan secrets:reencrypt`, then remove
    | the previous key.
    |
    */

    'key' => env('SECRETS_KEY'),

    'previous_keys' => array_values(array_filter(
        explode(',', (string) env('SECRETS_PREVIOUS_KEYS', ''))
    )),

    'cipher' => 'AES-256-CBC',

];
