<?php

namespace App\Modules\Identity;

use App\Modules\Identity\Fortify\CreateNewUser;
use App\Modules\Identity\Fortify\ResetUserPassword;
use App\Modules\Identity\Fortify\UpdateUserPassword;
use App\Modules\Identity\Fortify\UpdateUserProfileInformation;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Inertia\Inertia;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\LoginRateLimiter;

class IdentityServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::updateUserProfileInformationUsing(UpdateUserProfileInformation::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);

        Fortify::loginView(fn () => Inertia::render('Identity/Login'));
        Fortify::registerView(fn () => Inertia::render('Identity/Register'));
        $this->loadRoutesFrom(__DIR__.'/routes.php');

        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(5)->by(app(LoginRateLimiter::class)->throttleKeyFor($request));
        });
    }
}
