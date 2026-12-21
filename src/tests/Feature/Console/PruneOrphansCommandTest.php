<?php

use App\Modules\Categories\Models\Category;
use App\Modules\Identity\Models\SecurityEvent;
use App\Modules\Identity\Models\User;
use App\Modules\Secrets\Models\Secret;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

/**
 * Inserts rows whose user does not exist. Categories and secrets have a
 * foreign key, so it is switched off for the inserts (as if the schema
 * had been changed by hand).
 */
function createOrphans(): void
{
    $owner = User::factory()->create();
    $category = Category::factory()->for($owner)->create(['name' => 'Orphan']);
    Secret::factory()->inCategory($category)->create(['title' => 'Orphan']);

    DB::statement('SET session_replication_role = replica');
    DB::table('users')->where('id', $owner->id)->delete();
    DB::statement('SET session_replication_role = origin');

    DB::table('sessions')->insert(['id' => 'orphan', 'user_id' => 999999, 'payload' => '', 'last_activity' => time()]);
    DB::table('password_reset_tokens')->insert(['email' => 'gone@example.com', 'token' => 'x', 'created_at' => now()]);
}

/**
 * Rows that must stay: a user with data, their session and reset token,
 * a guest session, and a failed login with an unknown email.
 */
function createKeptRecords(): User
{
    $user = User::factory()->create(['email' => 'kept@example.com']);
    $category = Category::factory()->for($user)->create();
    Secret::factory()->inCategory($category)->create();
    Secret::factory()->for($user)->create();

    DB::table('sessions')->insert([
        ['id' => 'kept', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()],
        ['id' => 'guest', 'user_id' => null, 'payload' => '', 'last_activity' => time()],
    ]);
    DB::table('password_reset_tokens')->insert(['email' => 'kept@example.com', 'token' => 'y', 'created_at' => now()]);
    SecurityEvent::factory()->create(['user_id' => null]);

    return $user;
}

function recordCounts(): array
{
    return [
        'categories' => Category::count(),
        'secrets' => Secret::count(),
        'sessions' => DB::table('sessions')->count(),
        'password_reset_tokens' => DB::table('password_reset_tokens')->count(),
        'security_events' => SecurityEvent::count(),
    ];
}

it('deletes the records of users that no longer exist', function () {
    createOrphans();
    createKeptRecords();

    $this->artisan('users:prune-orphans')
        ->expectsTable(['', 'Deleted'], [
            ['Secrets', 1],
            ['Categories', 1],
            ['Sessions', 1],
            ['Password reset tokens', 1],
        ])
        ->expectsOutputToContain('4 orphaned record(s) deleted.')
        ->assertSuccessful();

    expect(recordCounts())->toBe([
        'categories' => 1,
        'secrets' => 2,
        'sessions' => 2,
        'password_reset_tokens' => 1,
        'security_events' => 1,
    ])
        ->and(Category::where('name', 'Orphan')->exists())->toBeFalse()
        ->and(Secret::where('title', 'Orphan')->exists())->toBeFalse()
        ->and(DB::table('sessions')->pluck('id')->sort()->values()->all())->toBe(['guest', 'kept']);
});

it('only counts in a dry run', function () {
    createOrphans();
    createKeptRecords();
    $before = recordCounts();

    $this->artisan('users:prune-orphans', ['--dry-run' => true])
        ->expectsTable(['', 'Would be deleted'], [
            ['Secrets', 1],
            ['Categories', 1],
            ['Sessions', 1],
            ['Password reset tokens', 1],
        ])
        ->expectsOutputToContain('Dry run: nothing was deleted.')
        ->assertSuccessful();

    expect(recordCounts())->toBe($before);
});

it('keeps everything when there are no orphans', function () {
    createKeptRecords();
    $before = recordCounts();

    $this->artisan('users:prune-orphans')
        ->expectsOutputToContain('0 orphaned record(s) deleted.')
        ->assertSuccessful();

    expect(recordCounts())->toBe($before);
});
