<?php

namespace App\Modules\LegacyImport;

use App\Modules\LegacyImport\Console\ImportLegacyDataCommand;
use App\Modules\LegacyImport\Encryption\LegacyDecrypter;
use Illuminate\Support\ServiceProvider;

/**
 * One-off import of the legacy application's data (Phase 6, D21). Reads
 * the legacy-db container; no routes, only an Artisan command.
 */
class LegacyImportServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Resolved only by the import: a missing key does not break the app.
        $this->app->singleton(LegacyDecrypter::class, fn () => LegacyDecrypter::fromConfig(config('legacy')));
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([ImportLegacyDataCommand::class]);
        }
    }
}
