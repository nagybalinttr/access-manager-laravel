<?php

use App\Modules\Categories\Models\Category;
use App\Modules\Identity\Models\User;
use App\Modules\LegacyImport\Actions\ImportLegacyData;
use App\Modules\LegacyImport\Data\ImportPlan;
use App\Modules\LegacyImport\Data\PlannedCategory;
use App\Modules\LegacyImport\Data\PlannedSecret;
use App\Modules\LegacyImport\Data\PlannedUser;
use App\Modules\LegacyImport\Exceptions\LegacyDataException;
use App\Modules\Secrets\Encryption\SecretsEncrypter;
use App\Modules\Secrets\Models\Secret;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

function importPlan(array $errors = []): ImportPlan
{
    return new ImportPlan(
        users: [
            new PlannedUser(1, 'Sirius Black', 'sirius@example.com', '2018-04-04 13:30:54'),
            new PlannedUser(2, 'remus', 'remus@example.com', '2019-01-02 03:04:05'),
        ],
        categories: [
            new PlannedCategory(10, 1, 'FTP'),
            new PlannedCategory(11, 2, 'FTP'),
        ],
        secrets: [
            new PlannedSecret(100, 10, 'Test server', 'admin', 'p4ss', "port: 22\n\nNote"),
            new PlannedSecret(101, 11, 'Live server', null, 'other', null),
        ],
        errors: $errors,
        warnings: [],
    );
}

it('imports the users, categories, and secrets with their owners', function () {
    expect(app(ImportLegacyData::class)->handle(importPlan()))
        ->toBe(['users' => 2, 'categories' => 2, 'secrets' => 2]);

    $sirius = User::where('email', 'sirius@example.com')->sole();
    $remus = User::where('email', 'remus@example.com')->sole();

    expect($sirius->name)->toBe('Sirius Black')
        ->and($sirius->created_at->toDateTimeString())->toBe('2018-04-04 13:30:54')
        ->and($sirius->email_verified_at)->toBeNull();

    $secret = Secret::where('title', 'Test server')->sole();

    expect($secret->user_id)->toBe($sirius->id)
        ->and($secret->category->name)->toBe('FTP')
        ->and($secret->category->user_id)->toBe($sirius->id)
        ->and($secret->username)->toBe('admin')
        ->and($secret->password)->toBe('p4ss')
        ->and($secret->notes)->toBe("port: 22\n\nNote");

    expect(Secret::where('title', 'Live server')->sole())
        ->user_id->toBe($remus->id)
        ->username->toBeNull()
        ->notes->toBeNull();
});

it('encrypts the secrets with SECRETS_KEY', function () {
    app(ImportLegacyData::class)->handle(importPlan());

    $stored = DB::table('secrets')->where('title', 'Test server')->value('password');

    expect($stored)->not->toContain('p4ss')
        ->and(app(SecretsEncrypter::class)->decryptString($stored))->toBe('p4ss');
});

it('gives every user a random password that is not a known value', function () {
    app(ImportLegacyData::class)->handle(importPlan());

    $hashes = User::query()->pluck('password');

    expect($hashes)->toHaveCount(2)
        ->and($hashes[0])->not->toBe($hashes[1])
        ->and(Hash::check('', $hashes[0]))->toBeFalse()
        ->and(Hash::check('password', $hashes[0]))->toBeFalse();
});

it('imports nothing from a plan with errors', function () {
    expect(fn () => app(ImportLegacyData::class)->handle(importPlan(['passwords #5: password longer than 255 characters.'])))
        ->toThrow(LegacyDataException::class, 'The import plan has errors');

    expect(User::count())->toBe(0);
});

it('imports only into an empty database', function (string $model) {
    $model::factory()->create();
    $before = [User::count(), Category::count(), Secret::count()];

    expect(fn () => app(ImportLegacyData::class)->handle(importPlan()))
        ->toThrow(LegacyDataException::class, 'The database is not empty');

    expect([User::count(), Category::count(), Secret::count()])->toBe($before);
})->with([
    'a user' => User::class,
    'a category' => Category::class,
    'a secret' => Secret::class,
]);

it('imports nothing when a row cannot be written', function () {
    $plan = importPlan();
    $broken = new ImportPlan($plan->users, $plan->categories, [
        ...$plan->secrets,
        new PlannedSecret(102, 99, 'Unknown category', null, 'x', null),
    ], [], []);

    expect(fn () => app(ImportLegacyData::class)->handle($broken))->toThrow(ErrorException::class);

    expect([User::count(), Category::count(), Secret::count()])->toBe([0, 0, 0]);
});
