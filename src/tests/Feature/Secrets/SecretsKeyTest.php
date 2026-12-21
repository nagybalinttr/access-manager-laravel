<?php

use App\Modules\Secrets\Encryption\SecretsEncrypter;
use App\Modules\Secrets\Models\Secret;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Encryption\Encrypter;
use Illuminate\Encryption\MissingAppKeyException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

/**
 * Sets the secrets keys as in .env and builds the encrypter again.
 *
 * @param  list<string>  $previousKeys
 */
function useSecretsKeys(?string $key, array $previousKeys = []): void
{
    config(['secrets.key' => $key, 'secrets.previous_keys' => $previousKeys]);
    app()->forgetInstance(SecretsEncrypter::class);
}

function newSecretsKey(): string
{
    return 'base64:'.base64_encode(Encrypter::generateKey('AES-256-CBC'));
}

function storedPassword(Secret $secret): string
{
    return DB::table('secrets')->where('id', $secret->id)->value('password');
}

it('encrypts the secrets with SECRETS_KEY, not with APP_KEY', function () {
    $secret = Secret::factory()->create(['password' => 'correct-horse-battery-staple']);

    expect(app(SecretsEncrypter::class)->decryptString(storedPassword($secret)))->toBe('correct-horse-battery-staple')
        ->and(fn () => Crypt::decryptString(storedPassword($secret)))->toThrow(DecryptException::class);
});

it('refuses to work without SECRETS_KEY', function () {
    useSecretsKeys(null);

    Secret::factory()->create();
})->throws(MissingAppKeyException::class, 'SECRETS_KEY');

it('reads secrets encrypted with a previous key', function () {
    $oldKey = config('secrets.key');
    $secret = Secret::factory()->create(['password' => 'old-key-password']);

    useSecretsKeys(newSecretsKey(), [$oldKey]);

    expect($secret->fresh()->password)->toBe('old-key-password');
});

it('re-encrypts the secrets of a previous key with the current key', function () {
    $oldKey = config('secrets.key');
    $secret = Secret::factory()->create([
        'username' => 'anna@example.com',
        'password' => 'old-key-password',
        'notes' => null,
    ]);
    $updatedAt = DB::table('secrets')->where('id', $secret->id)->value('updated_at');

    $newKey = newSecretsKey();
    useSecretsKeys($newKey, [$oldKey]);

    $this->artisan('secrets:reencrypt')
        ->expectsOutputToContain('1 secret(s) re-encrypted')
        ->assertSuccessful();

    // The previous key is no longer needed.
    useSecretsKeys($newKey);

    expect($secret->fresh())
        ->username->toBe('anna@example.com')
        ->password->toBe('old-key-password')
        ->notes->toBeNull()
        ->and(DB::table('secrets')->where('id', $secret->id)->value('updated_at'))->toBe($updatedAt);
});

it('leaves the secrets that already use the current key unchanged', function () {
    $secret = Secret::factory()->create();
    $stored = storedPassword($secret);

    $this->artisan('secrets:reencrypt')
        ->expectsOutputToContain('0 secret(s) re-encrypted')
        ->assertSuccessful();

    expect(storedPassword($secret))->toBe($stored);
});

it('changes nothing when a secret cannot be decrypted', function () {
    $first = Secret::factory()->create();
    Secret::factory()->create();
    $stored = storedPassword($first);

    // The key of the second secret is lost: it is not among the previous keys.
    useSecretsKeys(newSecretsKey(), [config('secrets.key')]);
    DB::table('secrets')->where('id', '!=', $first->id)
        ->update(['password' => (new Encrypter(Encrypter::generateKey('AES-256-CBC'), 'AES-256-CBC'))->encryptString('lost')]);

    expect(fn () => $this->artisan('secrets:reencrypt')->run())->toThrow(DecryptException::class)
        ->and(storedPassword($first))->toBe($stored);
});
