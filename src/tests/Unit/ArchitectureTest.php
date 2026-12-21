<?php

use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\Attributes\UseModel;
use Illuminate\Foundation\Http\FormRequest;

/*
|--------------------------------------------------------------------------
| Module dependencies
|--------------------------------------------------------------------------
|
| Each module lists the modules it may depend on (see docs/domain.md).
| Add a new module here when it is created.
|
*/

const MODULES = [
    'Identity' => [],
    'Categories' => ['Identity'],
    'Secrets' => ['Categories', 'Identity'],
    'LegacyImport' => ['Categories', 'Identity', 'Secrets'],
];

foreach (MODULES as $module => $allowed) {
    $forbidden = array_values(array_diff(array_keys(MODULES), [$module], $allowed));

    if ($forbidden !== []) {
        arch("{$module} does not depend on ".implode(', ', $forbidden))
            ->expect("App\\Modules\\{$module}")
            ->not->toUse(array_map(fn (string $other) => "App\\Modules\\{$other}", $forbidden));
    }

    foreach ($allowed as $other) {
        arch("{$module} uses only the public parts of {$other}")
            ->expect("App\\Modules\\{$module}")
            ->not->toUse([
                "App\\Modules\\{$other}\\Controllers",
                "App\\Modules\\{$other}\\Requests",
                "App\\Modules\\{$other}\\Policies",
            ]);
    }
}

arch('shared code does not depend on modules')
    ->expect('App\Shared')
    ->not->toUse('App\Modules');

arch('modules do not depend on the application shell')
    ->expect('App\Modules')
    ->not->toUse(['App\Console', 'App\Http', 'App\Providers']);

/*
|--------------------------------------------------------------------------
| Conventions
|--------------------------------------------------------------------------
*/

foreach (array_keys(MODULES) as $module) {
    arch("{$module} actions have a handle method")
        ->expect("App\\Modules\\{$module}\\Actions")
        ->classes()
        ->toHaveMethod('handle');

    arch("{$module} controllers have the Controller suffix")
        ->expect("App\\Modules\\{$module}\\Controllers")
        ->classes()
        ->toHaveSuffix('Controller');

    arch("{$module} policies have the Policy suffix")
        ->expect("App\\Modules\\{$module}\\Policies")
        ->classes()
        ->toHaveSuffix('Policy');

    arch("{$module} form requests have the Request suffix")
        ->expect("App\\Modules\\{$module}\\Requests")
        ->classes()
        ->toHaveSuffix('Request');

    arch("{$module} form requests extend FormRequest")
        ->expect("App\\Modules\\{$module}\\Requests")
        ->classes()
        ->toExtend(FormRequest::class);

    // Actions receive plain values, not the request (docs/modules.md).
    arch("{$module} actions do not depend on the HTTP layer")
        ->expect("App\\Modules\\{$module}\\Actions")
        ->not->toUse(['Illuminate\\Http', 'Illuminate\\Foundation\\Http']);

    // Laravel cannot guess the factory of a model outside App\\Models.
    arch("{$module} models declare their factory")
        ->expect("App\\Modules\\{$module}\\Models")
        ->classes()
        ->toHaveAttribute(UseFactory::class);
}

arch('factories declare their model')
    ->expect('Database\\Factories')
    ->classes()
    ->toHaveAttribute(UseModel::class);

/*
|--------------------------------------------------------------------------
| General code safety
|--------------------------------------------------------------------------
*/

arch()->preset()->php();

arch()->preset()->security();

arch('no debugging helpers or env() outside config')
    ->expect(['dd', 'ddd', 'env'])
    ->not->toBeUsed();
