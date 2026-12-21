<?php

namespace App\Modules\Secrets\Actions;

use App\Modules\Secrets\Encryption\SecretsEncrypter;
use Illuminate\Support\Facades\DB;

class ReencryptSecrets
{
    private const FIELDS = ['username', 'password', 'notes'];

    public function __construct(private SecretsEncrypter $encrypter) {}

    /**
     * Encrypts every secret field that still uses a previous key with the
     * current SECRETS_KEY. All or nothing: if one value cannot be decrypted,
     * nothing is changed. Works on the raw rows, so `updated_at` is kept.
     *
     * @return int The number of secrets re-encrypted.
     */
    public function handle(): int
    {
        return DB::transaction(function () {
            $count = 0;

            DB::table('secrets')->select(['id', ...self::FIELDS])->orderBy('id')
                ->lazyById()
                ->each(function (object $row) use (&$count) {
                    $changes = [];

                    foreach (self::FIELDS as $field) {
                        $value = $row->{$field};

                        if ($value !== null && ! $this->encrypter->usesCurrentKey($value)) {
                            $changes[$field] = $this->encrypter->encryptString($this->encrypter->decryptString($value));
                        }
                    }

                    if ($changes !== []) {
                        DB::table('secrets')->where('id', $row->id)->update($changes);
                        $count++;
                    }
                });

            return $count;
        });
    }
}
