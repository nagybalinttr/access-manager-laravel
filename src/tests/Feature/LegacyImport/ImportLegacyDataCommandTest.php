<?php

use App\Modules\Categories\Models\Category;
use App\Modules\Identity\Models\User;
use App\Modules\LegacyImport\Actions\ReadLegacyData;
use App\Modules\LegacyImport\Data\LegacyData;
use App\Modules\Secrets\Models\Secret;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->key = random_bytes(32);
    config(['legacy.secret_key' => bin2hex($this->key)]);
});

/**
 * The legacy database the command reads: one user without an email
 * address, one category, and two secrets, one in a missing category.
 */
function fakeLegacyDatabase(): void
{
    [$fields, $value] = legacyFields([
        ['name' => 'username', 'type' => 'text', 'value' => 'admin'],
        ['name' => 'password', 'type' => 'password', 'value' => 'very-private-value'],
    ], test()->key);

    $secret = ['title' => 'Test server', 'fields' => $fields, 'value' => $value, 'comment' => ''];

    app()->instance(ReadLegacyData::class, Mockery::mock(ReadLegacyData::class, fn ($mock) => $mock
        ->shouldReceive('handle')
        ->andReturn(new LegacyData(
            users: [['id' => 1, 'username' => 'sirius', 'firstname' => '', 'lastname' => '', 'email' => '', 'reg_date' => '2018-04-04 13:30:54']],
            categories: [['id' => 10, 'uid' => 1, 'name' => 'FTP']],
            secrets: [['id' => 100, 'cid' => 10] + $secret, ['id' => 101, 'cid' => 77] + $secret],
        ))));
}

function counts(): array
{
    return [User::count(), Category::count(), Secret::count()];
}

it('shows the report of a dry run and writes nothing', function () {
    fakeLegacyDatabase();

    $this->artisan('legacy:import', ['--dry-run' => true, '--email' => ['sirius:sirius@example.com']])
        ->expectsTable(['', 'In the legacy database', 'To import'], [
            ['Users', 1, 1],
            ['Categories', 1, 1],
            ['Secrets', 2, 1],
        ])
        ->expectsOutputToContain('passwords #101: left out, its category #77 does not exist.')
        ->expectsOutputToContain('Dry run: nothing was written.')
        ->assertSuccessful();

    expect(counts())->toBe([0, 0, 0]);
});

it('imports the legacy data', function () {
    fakeLegacyDatabase();

    $this->artisan('legacy:import', ['--email' => ['sirius:sirius@example.com']])
        ->expectsOutputToContain('Imported 1 user(s), 1 category(ies), and 1 secret(s).')
        ->expectsOutputToContain('Forgot your password?')
        ->assertSuccessful();

    expect(counts())->toBe([1, 1, 1])
        ->and(Secret::sole()->password)->toBe('very-private-value');
});

it('lists the errors and imports nothing', function (bool $dryRun) {
    fakeLegacyDatabase();

    $this->artisan('legacy:import', ['--dry-run' => $dryRun])
        ->expectsOutputToContain('users #1 (sirius): has no email address; give one with --email=sirius:<address>.')
        ->expectsOutputToContain('Nothing was imported.')
        ->assertFailed();

    expect(counts())->toBe([0, 0, 0]);
})->with(['dry run' => true, 'import' => false]);

it('refuses a database that is not empty, already in the dry run', function (bool $dryRun) {
    fakeLegacyDatabase();
    User::factory()->create();

    $this->artisan('legacy:import', ['--dry-run' => $dryRun, '--email' => ['sirius:sirius@example.com']])
        ->expectsOutputToContain('The database is not empty')
        ->assertFailed();

    expect(counts())->toBe([1, 0, 0]);
})->with(['dry run' => true, 'import' => false]);

it('rejects a malformed --email option', function (array $emails, string $message) {
    fakeLegacyDatabase();

    $this->artisan('legacy:import', ['--dry-run' => true, '--email' => $emails])
        ->expectsOutputToContain($message)
        ->assertFailed();
})->with([
    'no colon' => [['sirius'], '--email must look like username:address.'],
    'no address' => [['sirius:'], '--email must look like username:address.'],
    'twice' => [['sirius:a@example.com', 'sirius:b@example.com'], '--email is given twice for "sirius".'],
]);

it('explains how to start the legacy database when it cannot be read', function () {
    app()->instance(ReadLegacyData::class, Mockery::mock(ReadLegacyData::class, fn ($mock) => $mock
        ->shouldReceive('handle')
        ->andThrow(new QueryException('legacy', 'select * from users', [], new PDOException('Connection refused')))));

    $this->artisan('legacy:import', ['--dry-run' => true])
        ->expectsOutputToContain('docker compose --profile legacy up -d legacy-db')
        ->assertFailed();
});

it('explains a missing legacy key', function () {
    fakeLegacyDatabase();
    config(['legacy.secret_key' => null]);

    $this->artisan('legacy:import', ['--dry-run' => true])
        ->expectsOutputToContain('LEGACY_SECRET_KEY must be 64 hexadecimal characters.')
        ->assertFailed();
});

it('never prints a decrypted value', function (array $options) {
    fakeLegacyDatabase();

    Artisan::call('legacy:import', $options);

    expect(Artisan::output())->not->toContain('very-private-value')
        ->not->toContain('admin');
})->with([
    'dry run' => [['--dry-run' => true, '--email' => ['sirius:sirius@example.com']]],
    'import' => [['--email' => ['sirius:sirius@example.com']]],
    'errors' => [['--dry-run' => true]],
]);
