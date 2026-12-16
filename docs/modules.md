# Module conventions

How the modular monolith is structured and how to add to it. Business
modules and the reasons behind them are described in
[domain.md](domain.md).

Rules marked with ✅ are enforced automatically by
`src/tests/Unit/ArchitectureTest.php`.

## Layers

| Layer                 | Location                                  | Contains                                                       | May depend on                              |
|-----------------------|-------------------------------------------|----------------------------------------------------------------|--------------------------------------------|
| **Modules**           | `app/Modules/{Module}`                    | Business capabilities (Identity, Categories, Secrets)          | Allowed modules (see below) and Shared     |
| **Shared**            | `app/Shared`                              | Technical code without business concepts, used by ≥ 2 modules  | Nothing in `app/Modules` ✅                 |
| **Application shell** | `app/Http`, `app/Providers`, `bootstrap/` | Framework glue: middleware, shared Inertia props, providers    | Any module                                 |

Modules do not depend on the application shell ✅. For example, module
controllers do not extend `App\Http\Controllers\Controller`.

## Module structure

```text
app/Modules/Categories/
├── CategoriesServiceProvider.php   entry point: registers routes (later policies, etc.)
├── routes.php                      the module's routes, inside the `web` middleware group
├── Actions/                        one use case per class
├── Controllers/                    HTTP layer
├── Models/                         Eloquent models
├── Policies/                       authorization
└── Requests/                       Form Requests (validation)
```

Create a directory only when it gets its first file — including
`routes.php`, which is created when the module gets its first own route.

**Exception — `Identity/Fortify/`:** classes that implement Laravel
Fortify contracts (`CreateNewUser`, `UpdateUserPassword`, …). They keep
Fortify's method names (`create`, `update`, `reset`) instead of
`handle()`, so they are not Actions and do not live in `Actions/`.
Fortify registers its own routes (`/login`, `/register`, `/user/password`,
…); `IdentityServiceProvider` only tells Fortify which classes and Inertia
pages to use.

### Registration

-   Each module has a `{Module}ServiceProvider` in its root directory,
    registered in `bootstrap/providers.php`.
-   The provider loads the module's routes with
    `$this->loadRoutesFrom(__DIR__.'/routes.php')` in `boot()`.
-   `routes.php` wraps its routes in `Route::middleware('web')->group(...)`.
    `loadRoutesFrom()` does not apply the `web` group by itself.

> Laravel silently skips providers in `bootstrap/providers.php` whose
> class cannot be found. A typo in a module's directory or namespace
> therefore produces no error — the module's routes are simply missing.
> Every module needs at least one feature test that requests one of its
> routes by name.

## Naming

| Item           | Convention                                                 | Example                                   |
|----------------|------------------------------------------------------------|-------------------------------------------|
| Module         | Business capability, PascalCase, plural for resources      | `Categories`, `Secrets`, `Identity`       |
| Namespace      | `App\Modules\{Module}`                                     | `App\Modules\Categories`                  |
| Provider       | `{Module}ServiceProvider`                                  | `CategoriesServiceProvider`               |
| Model          | Singular                                                   | `Category`                                |
| Controller     | Singular model + `Controller` ✅                            | `CategoryController`                      |
| Action         | Verb + noun, no suffix                                     | `CreateCategory`, `ListCategories`        |
| Form Request   | `Store` / `Update` + model + `Request`                     | `StoreCategoryRequest`                    |
| Policy         | Model + `Policy`                                           | `CategoryPolicy`                          |
| URL            | Plural, kebab-case                                         | `/categories`, `/categories/{category}`   |
| Route name     | `{resource}.{action}` with resource action names           | `categories.index`, `profile.edit`        |
| Table          | Plural, snake_case                                         | `categories`                              |
| Inertia page   | `resources/js/pages/{Module}/{Page}.tsx`                   | `pages/Categories/Index.tsx`              |
| Feature test   | `tests/Feature/{Module}/{Behaviour}Test.php`               | `tests/Feature/Categories/ListCategoriesTest.php` |

Resource action names: `index`, `create`, `store`, `show`, `edit`,
`update`, `destroy`.

Protected routes use **one** middleware call:
`Route::middleware(['web', 'auth'])`. Chaining
`->middleware('web')->middleware('auth')` replaces the first call — the
route would lose the `web` group (no session, no CSRF, no Inertia).

### Models and factories

Models live in their module (`App\Modules\Identity\Models\User`), but
factories stay in `database/factories`. Laravel cannot guess the pairing
for module models, so both sides declare it:

```php
#[UseFactory(UserFactory::class)]   // on the model
#[UseModel(User::class)]            // on the factory
```

Without them `User::factory()` fails with
`Class "Database\Factories\Modules\…Factory" not found`.

## Actions

-   **Every use case has an Action**, including read-only ones. Revisit
    this rule if trivial Actions become noise.
-   One public method: `handle()` ✅. Dependencies come through the
    constructor, input through `handle()` parameters.
-   Controllers receive Actions through dependency injection and contain
    no business logic: request in → Action → response out.

## Dependencies between modules

Allowed direction (also defined in the `MODULES` constant of the
architecture test):

```text
Secrets  ──>  Categories  ──>  Identity
```

-   A module may depend only on the modules listed for it ✅. No cycles.
-   From an allowed module, only its **public parts** may be used:
    `Models/` and `Actions/`. `Controllers/`, `Requests/`, `Policies/`,
    and `routes.php` are internal ✅.

### Eloquent relations

Relations are defined **only on the dependent side**:

```php
// Secrets module — allowed
public function category(): BelongsTo { return $this->belongsTo(Category::class); }

// Categories module — not allowed: Categories must not know about Secrets
public function secrets(): HasMany { return $this->hasMany(Secret::class); }
```

-   Query from the dependent side: `Secret::whereBelongsTo($category)`.
-   Deletion behaviour is defined by foreign keys in the dependent
    module's migration (`ON DELETE SET NULL` / `CASCADE`), not by code in
    the module that is depended on.

## Shared code

Code goes into `app/Shared` only if **all** of the following hold:

1.  It is technical and contains no business concept (a pagination
    helper, a base exception, a trait — not a `CategoryHelper`).
2.  At least two modules actually use it. Until then it stays in the
    module that needs it.
3.  It does not depend on any module ✅.

`app/Shared` does not exist yet; create it with its first file.

## Outside the modules

| Item                   | Location                                   | Reason                                                          |
|------------------------|--------------------------------------------|-----------------------------------------------------------------|
| Migrations, factories, seeders | `database/`                        | Laravel tooling (`make:migration`, factory discovery) works there by default. |
| React pages            | `resources/js/pages/{Module}/`             | Vite and the Inertia page resolver work from `resources/js`.    |
| Shared React code      | `resources/js/components`, `layouts`, `types` | Used across modules.                                         |
| Tests                  | `tests/Feature/{Module}/`, `tests/Unit/{Module}/` | `tests/Pest.php` and `phpunit.xml` are configured for these directories. Tests that touch the database add `uses(RefreshDatabase::class)` per file. |

## Application shell: shared Inertia props

`App\Http\Middleware\HandleInertiaRequests::share()` sends to every page:

| Prop        | Content                                                      |
|-------------|--------------------------------------------------------------|
| `appName`   | `config('app.name')`                                         |
| `auth.user` | `id`, `name`, `email` of the logged-in user, or `null`. Fields are listed explicitly — props are visible in the page HTML. |
| `status`    | The session `status` flash message (e.g. from Fortify), or `null` |
| `errors`    | Validation errors (added by Inertia). Forms on pages with several forms read their own error bag via `errorBag`. |

Keep `resources/js/types/inertia.d.ts` in sync when adding a shared prop.

## Adding a new module

1.  Create `app/Modules/{Module}/{Module}ServiceProvider.php` and
    `routes.php`.
2.  Register the provider in `bootstrap/providers.php`.
3.  Add the module and its allowed dependencies to `MODULES` in
    `tests/Unit/ArchitectureTest.php`, and to [domain.md](domain.md).
4.  Implement the first use case: Action → Controller → route → Inertia
    page.
5.  Add a feature test that requests the route by name.
6.  Run the checks:

```bash
docker compose exec app php artisan test
docker compose exec app composer analyse
docker compose exec app ./vendor/bin/pint --test
docker compose exec node npm run typecheck
```

The `Categories` module is the reference implementation.

## Automated checks

`src/tests/Unit/ArchitectureTest.php` contains:

-   module dependency direction and public-part rules;
-   Shared and application-shell rules;
-   Action and Controller naming;
-   Pest `php` and `security` presets (no `var_dump`, `die`, `md5`,
    `rand`, `str_shuffle`, `eval`, …);
-   no `dd`, `ddd`, or `env()` in application code (`env()` belongs in
    `config/` only).

Pest's `laravel` preset is intentionally not used: it assumes the
default layer-based structure (providers only in `App\Providers`,
controllers only in `App\Http\Controllers`, models only in
`App\Models`) and conflicts with the module layout.
