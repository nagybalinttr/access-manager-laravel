<?php

use App\Modules\Identity\Enums\SecurityEventType;
use App\Modules\Identity\Models\SecurityEvent;
use App\Modules\Identity\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Console\Scheduling\Event as ScheduledEvent;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

/**
 * The types of the recorded events, oldest first.
 *
 * @return list<string>
 */
function recordedTypes(): array
{
    return SecurityEvent::orderBy('id')->get()->map(fn (SecurityEvent $event) => $event->type->value)->all();
}

it('records a successful login with the IP address and the user agent', function () {
    $user = User::factory()->create();

    $this->withHeader('User-Agent', 'TestBrowser/1.0')
        ->post(route('login'), ['email' => $user->email, 'password' => 'password']);

    $event = SecurityEvent::sole();
    expect($event->type)->toBe(SecurityEventType::Login)
        ->and($event->user_id)->toBe($user->id)
        ->and($event->ip_address)->toBe('127.0.0.1')
        ->and($event->user_agent)->toBe('TestBrowser/1.0')
        ->and($event->created_at)->not->toBeNull();
});

it('records a failed login of a known account without the typed password', function () {
    $user = User::factory()->create();

    $this->post(route('login'), ['email' => $user->email, 'password' => 'typed-wrong-password']);

    $event = SecurityEvent::sole();
    expect($event->type)->toBe(SecurityEventType::LoginFailed)
        ->and($event->user_id)->toBe($user->id)
        ->and(json_encode($event->getAttributes()))->not->toContain('typed-wrong-password');
});

it('records a failed login of an unknown email without the email address', function () {
    $this->post(route('login'), ['email' => 'unknown-person@example.com', 'password' => 'whatever-password']);

    $event = SecurityEvent::sole();
    expect($event->type)->toBe(SecurityEventType::LoginFailed)
        ->and($event->user_id)->toBeNull()
        ->and(json_encode($event->getAttributes()))->not->toContain('unknown-person')
        ->not->toContain('whatever-password');
});

it('records the attempts blocked by the login rate limit', function () {
    $user = User::factory()->create();

    foreach (range(1, 6) as $attempt) {
        $this->post(route('login'), ['email' => $user->email, 'password' => 'wrong-password']);
    }

    expect(recordedTypes())->toBe([...array_fill(0, 5, 'login_failed'), 'lockout'])
        ->and(SecurityEvent::where('type', SecurityEventType::Lockout)->sole()->user_id)->toBe($user->id);
});

it('finds the account of a lockout whatever the case of the typed email', function () {
    $user = User::factory()->create(['email' => 'locked-out@example.com']);

    foreach (range(1, 6) as $attempt) {
        $this->post(route('login'), ['email' => 'Locked-Out@Example.COM', 'password' => 'wrong-password']);
    }

    expect(SecurityEvent::where('type', SecurityEventType::Lockout)->sole()->user_id)->toBe($user->id);
});

it('records a logout', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('logout'));

    expect(SecurityEvent::sole())
        ->type->toBe(SecurityEventType::Logout)
        ->user_id->toBe($user->id);
});

it('records a registration and the login that follows it', function () {
    $this->post(route('register'), [
        'name' => 'New User',
        'email' => 'new-user@example.com',
        'password' => 'a-long-enough-password',
        'password_confirmation' => 'a-long-enough-password',
    ]);

    $user = User::where('email', 'new-user@example.com')->sole();
    expect(recordedTypes())->toBe(['registered', 'login'])
        ->and(SecurityEvent::pluck('user_id')->unique()->all())->toBe([$user->id]);
});

it('records a password change', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->put(route('user-password.update'), [
        'current_password' => 'password',
        'password' => 'a-new-strong-password',
        'password_confirmation' => 'a-new-strong-password',
    ]);

    expect(SecurityEvent::sole())
        ->type->toBe(SecurityEventType::PasswordChanged)
        ->user_id->toBe($user->id);
});

it('records a password reset', function () {
    Notification::fake();
    $user = User::factory()->create();

    $this->post(route('password.email'), ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user) {
        $this->post(route('password.update'), [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'a-new-strong-password',
            'password_confirmation' => 'a-new-strong-password',
        ]);

        return true;
    });

    expect(SecurityEvent::sole())
        ->type->toBe(SecurityEventType::PasswordReset)
        ->user_id->toBe($user->id);
});

it('deletes the events of a deleted user', function () {
    $user = User::factory()->create();
    SecurityEvent::factory()->count(2)->for($user)->create();

    $user->delete();

    expect(SecurityEvent::count())->toBe(0);
});

it('prunes the events older than 90 days', function () {
    $old = SecurityEvent::factory()->create(['created_at' => now()->subDays(91)]);
    $recent = SecurityEvent::factory()->create(['created_at' => now()->subDays(89)]);

    $this->artisan('model:prune', ['--model' => [SecurityEvent::class]])->assertSuccessful();

    expect(SecurityEvent::pluck('id')->all())->toBe([$recent->id])
        ->and(SecurityEvent::find($old->id))->toBeNull();
});

it('schedules the pruning daily', function () {
    $prune = collect(app(Schedule::class)->events())
        ->first(fn (ScheduledEvent $event) => str_contains((string) $event->command, 'model:prune'));

    expect($prune)->not->toBeNull()
        ->and($prune->command)->toContain(SecurityEvent::class)
        ->and($prune->expression)->toBe('0 0 * * *');
});
