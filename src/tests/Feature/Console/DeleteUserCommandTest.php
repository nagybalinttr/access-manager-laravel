<?php

use App\Modules\Categories\Models\Category;
use App\Modules\Identity\Models\SecurityEvent;
use App\Modules\Identity\Models\User;
use App\Modules\Secrets\Models\Secret;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

/**
 * A user with two categories, three secrets (one without a category),
 * two security events, a session, and a password reset token.
 */
function userWithData(string $email): User
{
    $user = User::factory()->create(['name' => 'Sirius Black', 'email' => $email]);
    $categories = Category::factory()->for($user)->count(2)->create();
    Secret::factory()->inCategory($categories[0])->count(2)->create();
    Secret::factory()->for($user)->create();
    SecurityEvent::factory()->for($user)->count(2)->create();
    DB::table('sessions')->insert(['id' => "session-{$user->id}", 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
    DB::table('password_reset_tokens')->insert(['email' => $email, 'token' => 'x', 'created_at' => now()]);

    return $user;
}

function dataOf(User $user): array
{
    return [
        'user' => User::whereKey($user->id)->count(),
        'categories' => Category::whereBelongsTo($user)->count(),
        'secrets' => Secret::whereBelongsTo($user)->count(),
        'security_events' => SecurityEvent::whereBelongsTo($user)->count(),
        'sessions' => DB::table('sessions')->where('user_id', $user->id)->count(),
        'password_reset_tokens' => DB::table('password_reset_tokens')->where('email', $user->email)->count(),
    ];
}

it('shows what will be deleted and deletes the user with all their data after confirmation', function () {
    $sirius = userWithData('sirius@example.com');
    $remus = userWithData('remus@example.com');

    $this->artisan('users:delete', ['email' => 'sirius@example.com'])
        ->expectsOutputToContain('Sirius Black <sirius@example.com>')
        ->expectsTable(['', 'To delete'], [
            ['Categories', 2],
            ['Secrets', 3],
            ['Security events', 2],
            ['Sessions', 1],
            ['Password reset tokens', 1],
        ])
        ->expectsConfirmation('Delete this user and all their data? This cannot be undone.', 'yes')
        ->expectsOutputToContain('User sirius@example.com and all their data deleted.')
        ->assertSuccessful();

    expect(dataOf($sirius))->toBe(['user' => 0, 'categories' => 0, 'secrets' => 0, 'security_events' => 0, 'sessions' => 0, 'password_reset_tokens' => 0])
        ->and(dataOf($remus))->toBe(['user' => 1, 'categories' => 2, 'secrets' => 3, 'security_events' => 2, 'sessions' => 1, 'password_reset_tokens' => 1]);
});

it('deletes nothing when the deletion is not confirmed', function () {
    $sirius = userWithData('sirius@example.com');
    $before = dataOf($sirius);

    $this->artisan('users:delete', ['email' => 'sirius@example.com'])
        ->expectsConfirmation('Delete this user and all their data? This cannot be undone.', 'no')
        ->expectsOutputToContain('Nothing was deleted.')
        ->assertFailed();

    expect(dataOf($sirius))->toBe($before);
});

it('deletes nothing without interaction unless --force is given', function () {
    $sirius = userWithData('sirius@example.com');
    $before = dataOf($sirius);

    // Artisan::call() runs without the test's question mocks, like a script.
    expect(Artisan::call('users:delete', ['email' => 'sirius@example.com', '--no-interaction' => true]))->toBe(1)
        ->and(Artisan::output())->toContain('Nothing was deleted.')
        ->and(dataOf($sirius))->toBe($before);

    $this->artisan('users:delete', ['email' => 'sirius@example.com', '--force' => true])->assertSuccessful();

    expect(dataOf($sirius)['user'])->toBe(0);
});

it('finds the user whatever the letter case of the email', function () {
    $sirius = userWithData('sirius@example.com');

    $this->artisan('users:delete', ['email' => ' Sirius@Example.COM ', '--force' => true])->assertSuccessful();

    expect(dataOf($sirius)['user'])->toBe(0);
});

it('reports an unknown email address and deletes nothing', function () {
    userWithData('sirius@example.com');

    $this->artisan('users:delete', ['email' => 'nobody@example.com', '--force' => true])
        ->expectsOutputToContain('There is no user with the email address nobody@example.com.')
        ->assertFailed();

    expect(User::count())->toBe(1);
});
