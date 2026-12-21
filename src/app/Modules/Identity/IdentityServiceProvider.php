<?php

namespace App\Modules\Identity;

use App\Modules\Identity\Fortify\CreateNewUser;
use App\Modules\Identity\Fortify\LogoutResponse;
use App\Modules\Identity\Fortify\PasswordResetLinkResponse;
use App\Modules\Identity\Fortify\ResetUserPassword;
use App\Modules\Identity\Fortify\UpdateUserPassword;
use App\Modules\Identity\Fortify\UpdateUserProfileInformation;
use App\Modules\Identity\Listeners\RecordSecurityEvents;
use App\Modules\Identity\Models\SecurityEvent;
use Closure;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\Console\PruneCommand;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\LogoutResponse as LogoutResponseContract;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\LoginRateLimiter;

class IdentityServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(LogoutResponseContract::class, LogoutResponse::class);
        $this->app->singleton(SuccessfulPasswordResetLinkRequestResponse::class, PasswordResetLinkResponse::class);
        $this->app->singleton(FailedPasswordResetLinkRequestResponse::class, PasswordResetLinkResponse::class);
    }

    public function boot(): void
    {
        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::updateUserProfileInformationUsing(UpdateUserProfileInformation::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);

        Fortify::loginView(function () {
            // Also reached after the session has expired: make the encrypted
            // history entries of the previous session unreadable.
            Inertia::clearHistory();

            return Inertia::render('Identity/Login');
        });
        Fortify::registerView(fn () => Inertia::render('Identity/Register'));
        Fortify::requestPasswordResetLinkView(fn () => Inertia::render('Identity/ForgotPassword'));
        Fortify::resetPasswordView(fn (Request $request) => Inertia::render('Identity/ResetPassword', [
            'token' => $request->route('token'),
            'email' => $request->string('email')->value(),
        ]));

        $this->loadRoutesFrom(__DIR__.'/routes.php');

        // D6: at least 8 characters, as in the legacy app. Length matters more
        // than character classes (NIST SP 800-63B); the 72-byte limit is in
        // PasswordValidationRules.
        Password::defaults(fn () => Password::min(8));

        $this->configureRateLimiting();

        // D19: security events of the accounts, kept for 90 days.
        Event::subscribe(RecordSecurityEvents::class);

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule) {
            // model:prune only looks in app/Models by default: name the model.
            $schedule->command(PruneCommand::class, ['--model' => [SecurityEvent::class]])->daily();
        });
    }

    /**
     * Rate limits for the Fortify forms (M2). Every limited form allows five
     * attempts per minute; the sixth gets a validation error on the form.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(5)
            ->by(app(LoginRateLimiter::class)->throttleKeyFor($request))
            ->response(function (Request $request, array $headers) {
                // Fortify fires Lockout only with its own throttling, which
                // a named limiter replaces: fire it here (D19).
                event(new Lockout($request));

                return $this->tooManyAttempts('email')($request, $headers);
            }));

        // Added to every Fortify route in config/fortify.php; only the forms
        // listed here are limited.
        RateLimiter::for('identity-forms', function (Request $request) {
            $route = $request->route()?->getName();

            return match ($route) {
                'register.store', 'password.email', 'password.update' => Limit::perMinute(5)
                    ->by($route.'|'.$request->ip())
                    ->response($this->tooManyAttempts('email')),
                'user-password.update' => Limit::perMinute(5)
                    ->by($route.'|'.$request->user()?->getAuthIdentifier())
                    ->response($this->tooManyAttempts('current_password', 'updatePassword')),
                default => Limit::none(),
            };
        });
    }

    /**
     * Instead of the default 429 error page, which Inertia cannot show as a
     * page, send the user back to the form with an error on the given field.
     *
     * @return Closure(Request, array<string, int|string>): RedirectResponse
     */
    private function tooManyAttempts(string $field, string $errorBag = 'default'): Closure
    {
        return fn (Request $request, array $headers) => back()->withErrors([
            $field => __('Too many attempts. Please try again in :seconds seconds.', [
                'seconds' => $headers['Retry-After'] ?? 60,
            ]),
        ], $errorBag);
    }
}
