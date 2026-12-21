<?php

namespace App\Modules\Secrets;

use App\Modules\Secrets\Console\ReencryptSecretsCommand;
use App\Modules\Secrets\Encryption\SecretsEncrypter;
use Illuminate\Support\ServiceProvider;

class SecretsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SecretsEncrypter::class, fn () => SecretsEncrypter::fromConfig(config('secrets')));
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/routes.php');

        if ($this->app->runningInConsole()) {
            $this->commands([ReencryptSecretsCommand::class]);
        }
    }
}
