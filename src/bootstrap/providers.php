<?php

use App\Modules\Categories\CategoriesServiceProvider;
use App\Modules\Identity\IdentityServiceProvider;
use App\Modules\LegacyImport\LegacyImportServiceProvider;
use App\Modules\Secrets\SecretsServiceProvider;
use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    IdentityServiceProvider::class,
    CategoriesServiceProvider::class,
    SecretsServiceProvider::class,
    LegacyImportServiceProvider::class,
];
