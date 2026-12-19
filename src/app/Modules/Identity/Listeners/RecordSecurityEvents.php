<?php

namespace App\Modules\Identity\Listeners;

use App\Modules\Identity\Actions\RecordSecurityEvent;
use App\Modules\Identity\Enums\SecurityEventType;
use App\Modules\Identity\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Events\Dispatcher;
use Illuminate\Support\Str;
use Laravel\Fortify\Events\PasswordUpdatedViaController;

/**
 * Records the authentication events of Laravel and Fortify as security
 * events (D19). Only the user, the IP address and the user agent are stored:
 * never the credentials of a failed login, not even the email address.
 */
class RecordSecurityEvents
{
    public function __construct(private RecordSecurityEvent $record) {}

    public function login(Login $event): void
    {
        $this->store(SecurityEventType::Login, $event->user);
    }

    public function failed(Failed $event): void
    {
        // $event->user is the account if the email exists; $event->credentials
        // (email and password) is deliberately not used.
        $this->store(SecurityEventType::LoginFailed, $event->user);
    }

    public function lockout(Lockout $event): void
    {
        // The rate limiter runs before Fortify lowercases the typed email;
        // emails are stored in lowercase (lowercase_usernames).
        $email = $event->request->input('email');

        $this->store(SecurityEventType::Lockout, is_string($email) ? User::where('email', Str::lower($email))->first() : null);
    }

    public function logout(Logout $event): void
    {
        if ($event->user !== null) {
            $this->store(SecurityEventType::Logout, $event->user);
        }
    }

    public function registered(Registered $event): void
    {
        $this->store(SecurityEventType::Registered, $event->user);
    }

    public function passwordChanged(PasswordUpdatedViaController $event): void
    {
        $this->store(SecurityEventType::PasswordChanged, $event->user);
    }

    public function passwordReset(PasswordReset $event): void
    {
        $this->store(SecurityEventType::PasswordReset, $event->user);
    }

    /**
     * @return array<class-string, string>
     */
    public function subscribe(Dispatcher $events): array
    {
        return [
            Login::class => 'login',
            Failed::class => 'failed',
            Lockout::class => 'lockout',
            Logout::class => 'logout',
            Registered::class => 'registered',
            PasswordUpdatedViaController::class => 'passwordChanged',
            PasswordReset::class => 'passwordReset',
        ];
    }

    /**
     * @param  mixed  $user  The user of the event; Fortify's events document
     *                       it as App\Models\User, which does not exist here.
     */
    private function store(SecurityEventType $type, mixed $user): void
    {
        $this->record->handle(
            $type,
            $user instanceof User ? $user : null,
            request()->ip(),
            request()->userAgent(),
        );
    }
}
