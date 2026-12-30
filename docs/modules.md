# Module conventions

How the modular monolith is structured and how to add to it. Business
modules and the reasons behind them are described in
[domain.md](domain.md).

Rules marked with ✅ are enforced automatically by
`src/tests/Unit/ArchitectureTest.php`.

## Layers

| Layer                 | Location                                  | Contains                                                       | May depend on                              |
|-----------------------|-------------------------------------------|----------------------------------------------------------------|--------------------------------------------|
| **Modules**           | `app/Modules/{Module}`                    | Business capabilities (Identity, Categories, Secrets; LegacyImport for the one-off import) | Allowed modules (see below) and Shared     |
| **Shared**            | `app/Shared`                              | Technical code without business concepts, used by ≥ 2 modules  | Nothing in `app/Modules` ✅                 |
| **Application shell** | `app/Console`, `app/Http`, `app/Providers`, `bootstrap/` | Framework glue: middleware, shared Inertia props, providers; maintenance commands that span modules | Any module |

Modules do not depend on the application shell ✅. For example, module
controllers do not extend `App\Http\Controllers\Controller`.

## Module structure

```text
app/Modules/Categories/
├── CategoriesServiceProvider.php   entry point: registers the module's routes
├── routes.php                      the module's routes, inside the `web` middleware group
├── Actions/                        one use case per class
├── Controllers/                    HTTP layer
├── Console/                        Artisan commands (e.g. Secrets/ReencryptSecretsCommand); call an Action
├── Data/                           readonly data objects passed between Actions (e.g. LegacyImport/ImportPlan)
├── Encryption/                     encrypters and casts (e.g. Secrets/SecretsEncrypter)
├── Enums/                          PHP enums (e.g. Identity/SecurityEventType)
├── Exceptions/                     the module's exceptions (e.g. LegacyImport/LegacyDataException)
├── Listeners/                      event listeners and subscribers (e.g. Identity/RecordSecurityEvents)
├── Mapping/                        converting between data formats (e.g. LegacyImport/SecretFieldsMapper)
├── Middleware/                     HTTP middleware owned by the module (e.g. Identity/IgnoreRememberMe)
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
> routes by name; a module without routes (LegacyImport), a test that
> runs its command.

## Naming

| Item           | Convention                                                 | Example                                   |
|----------------|------------------------------------------------------------|-------------------------------------------|
| Module         | Business capability, PascalCase, plural for resources      | `Categories`, `Secrets`, `Identity`       |
| Namespace      | `App\Modules\{Module}`                                     | `App\Modules\Categories`                  |
| Provider       | `{Module}ServiceProvider`                                  | `CategoriesServiceProvider`               |
| Model          | Singular                                                   | `Category`                                |
| Controller     | Singular model + `Controller` ✅                            | `CategoryController`                      |
| Action         | Verb + noun, no suffix                                     | `CreateCategory`, `ListCategories`        |
| Form Request   | Model + `Request` if create and update share the rules, otherwise `Store` / `Update` + model + `Request` ✅; extends `FormRequest` ✅ | `CategoryRequest`                         |
| Policy         | Model + `Policy` ✅                                          | `CategoryPolicy`                          |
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

**Route order matters.** Laravel uses the first route that matches, and
`/secrets/{secret}` also matches `/secrets/create` (with
`{secret} = "create"`). Routes with a fixed segment (`/secrets/create`)
are therefore declared **before** routes with a parameter in the same
position; otherwise the create page returns `404`.

### Models and factories

Models live in their module (`App\Modules\Identity\Models\User`), but
factories stay in `database/factories`. Laravel cannot guess the pairing
for module models, so both sides declare it ✅:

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
-   Actions do not check permissions; the route has already done it
    (see below). They receive plain values (`string $name`), not the
    request; they do not use `Illuminate\Http` ✅.

## Ownership and authorization

Every user-owned record has a `user_id`. Two mechanisms enforce
ownership, and both are covered by tests that act as a second user:

| Situation                         | How                                                                  | Result for another user's record |
|-----------------------------------|----------------------------------------------------------------------|----------------------------------|
| Lists and searches                | The query is scoped: `Category::query()->whereBelongsTo($user)`      | Never loaded                     |
| Routes with a record (`{category}`) | Policy, attached to the route: `->can('update', 'category')`       | `403`                            |

```php
Route::put('/categories/{category}', [CategoryController::class, 'update'])
    ->name('categories.update')
    ->can('update', 'category');
```

-   The `can` middleware runs after route model binding and **before**
    the Form Request, so validation never runs for a forbidden record.
-   Policies live in `{Module}/Policies/` and are attached to the model
    with `#[UsePolicy(CategoryPolicy::class)]`, like `#[UseFactory]`.
-   Policy methods exist only for actions on an existing record
    (`view`, `update`, `delete`). Creating is allowed for every
    logged-in user. `view` is needed only where a record has its own
    page (`/secrets/{secret}`); categories have none.
-   The owner is **never** taken from the request. It is excluded from
    `#[Fillable]`, and the Action sets it from the logged-in user:

    ```php
    $category = new Category(['name' => $name]);
    $category->user()->associate($user);
    $category->save();
    ```

-   **Other records referenced by id** in the request (e.g. a secret's
    `category_id`) must belong to the user as well. A foreign key only
    checks that the record exists, so the Form Request scopes the
    `exists` rule to the user:

    ```php
    'category_id' => [
        'nullable',
        'integer',
        Rule::exists(Category::class, 'id')->where('user_id', $this->user()?->id),
    ],
    ```

    Another user's id gets the same message as a non-existent id, so the
    response does not reveal which ids exist. The Action sets the
    relation with `associate($categoryId)`, which accepts a model, an
    id, or `null` (removes the category).

## Validation

-   Submitted forms use a **Form Request** in `{Module}/Requests/`.
    `authorize()` returns `true` with a comment, because authorization
    is done by the route.
-   One request can serve create and update; it reads the current
    record with `$this->route('category')` (`null` when creating).
-   When a form has several fields, the request also returns the
    validated values in the shape the Action expects, so the controller
    does not read raw input:

    ```php
    $createSecret->handle($user, $request->secretFields(), $request->categoryId());
    ```

    `secretFields()` returns an array shape
    (`array{title: string, username: string|null, ...}`); empty optional
    fields become `null`.
-   Every database constraint has a matching validation rule, so the
    user gets a message instead of an exception. The constraint remains
    the last line of defence:

    | Database                   | Validation                                                                 |
    |----------------------------|----------------------------------------------------------------------------|
    | `varchar(150)`             | `max:150`                                                                  |
    | `UNIQUE (user_id, name)`   | `Rule::unique(Category::class)->where('user_id', $userId)->ignore($category)` |
    | FK `(category_id, user_id) → categories (id, user_id)` | `Rule::exists(Category::class, 'id')->where('user_id', $userId)` |
    | encrypted `text`           | `max:255` / `max:5000` on the plain value (the column has no limit, see [domain.md](domain.md)) |

-   Query-string input (e.g. `?search=`) is validated too, with
    `$request->validate([...])` in the controller: anyone can edit the
    URL, and `?search[]=x` would otherwise cause an error.
-   `TrimStrings` and `ConvertEmptyStringsToNull` run on every request:
    input arrives trimmed, and empty strings become `null`.

## Data sent to pages

Inertia props are visible in the page source, so pages receive only the
fields they display — never a whole model:

-   single records: an Action returns an array shape
    (`ShowCategory` → `array{id: int, name: string}`);
-   lists: the paginator maps each item with `->through(fn ($c) => [...])`.

A Pest `->has('categories.data.0', fn (Assert $item) => ...)` assertion
fails if an unexpected field appears.

### Encrypted and sensitive fields

-   Sensitive columns are encrypted with their own key (D5): the
    `EncryptedWithSecretsKey` cast uses `SecretsEncrypter`, built from
    `config/secrets.php` (`SECRETS_KEY`, `SECRETS_PREVIOUS_KEYS`). Not
    Laravel's `encrypted` cast, which uses `APP_KEY`; and not
    `Model::encryptUsing()`, which would change the key of every model.
    The columns are also listed in `#[Hidden]` on the model, so `toArray()` / `toJson()` never
    contain them by accident. An Action that needs them reads them
    explicitly (`$secret->password`), which decrypts the value.
-   A decrypted secret password is sent to the browser **only** by the
    pages of that one secret (its page and its edit form) and by the
    JSON endpoints the categories page calls when a category is opened
    (D15). List pages never contain the password or the notes in their
    props; tests assert that the password does not appear in the
    secrets list or the categories page response.
-   Encrypted columns cannot be searched or sorted in SQL; only plain
    columns (`title`) can.
-   Pages that show secrets must not stay in the browser (D15). The
    Secrets route group adds two middleware:
    -   `cache.headers:no_store;private` — `Cache-Control: no-store`, so
        the browser keeps the page neither in its cache nor on disk;
    -   `inertia.encrypt` — Inertia stores page props in the browser
        history (`history.state`); this encrypts them with a key kept in
        `sessionStorage` (AES-GCM, needs HTTPS or `localhost`).
-   **JSON for the categories page** (`Secrets\Controllers\CategorySecretsController`,
    in the Secrets module because it returns secrets):
    -   `GET /categories/{category}/secrets` — the secrets of one
        category, every field (`ListCategorySecrets`); authorized with
        `->can('view', 'category')`, which runs the Categories policy
        through the Gate without importing it;
    -   `GET /secret-groups/without-category` — the same for the secrets
        without a category;
    -   `GET /secret-groups/counts` — the number of secrets per category,
        for the badges (`CountSecretsByCategory`; no secret data).

    They use `cache.headers:no_store;private` but not `inertia.encrypt`:
    a JSON response is not an Inertia page and never enters the history.
    A guest gets **401** (the request asks for JSON), which the page
    turns into a reload to the login page. The frontend calls them with
    `lib/fetchJson`, which also restarts the header timer (D7).
-   The Inertia history is cleared (`Inertia::clearHistory()`) on logout
    (`Identity\Fortify\LogoutResponse`) and whenever the login page is
    shown. The key is deleted, so the Back button cannot show a secret
    again; Inertia requests the page from the server instead.

## Lists, pagination, and search

The reference is `Categories\Actions\ListCategories`:

-   `->paginate($user->per_page)` — the user's items per page (10, 25,
    50, or 100, chosen on the profile, D24); the `?page=` parameter is
    read automatically;
-   `->orderByRaw(AlphabeticalOrder::by('name'))->orderBy('id')` —
    Hungarian alphabetical order (D23); the second column keeps the order
    stable between pages. `AlphabeticalOrder::by()` takes a column name
    written in the code, never user input;
-   `->withQueryString()` — pagination links keep `?search=`;
-   search is an optional filter on the same list:
    `->when($search !== '', fn ($q) => $q->whereLike('name', LikePattern::contains($search)))`.
    `whereLike()` produces `ILIKE` on PostgreSQL (case-insensitive);
    `App\Shared\Database\LikePattern::contains()` escapes `%`, `_` and
    `\` so they match literally, and wraps the value in `%…%`;
-   further filters work the same way, each in its own `->when()`. The
    secrets list filters by category with `?category=`: empty means all,
    `none` means secrets without a category (`whereNull`), a number is a
    category id. The controller validates the value with
    `regex:/^(none|[1-9][0-9]*)$/`;
-   the page receives the current filters as a `filters` prop so the
    search box keeps its value. On the client, searching is a
    `router.get('/categories', { search })` visit, so results can be
    bookmarked.

The TypeScript type for a paginator is `Paginated<T>` in
`resources/js/types/pagination.d.ts`.

Deleting several items of a list (D25): the page uses
`hooks/useSelection.ts` (the selected ids among the visible ones) and
`components/SelectionBar.tsx` ("Select multiple", "Select all on this
page", "Delete selected"), and sends `router.delete('/secrets', { data:
{ ids, ...filters } })`. The action (`DeleteSecrets`, `DeleteCategories`)
deletes `whereBelongsTo($user)->whereKey($ids)` in a transaction and
throws `AuthorizationException` (403, rolled back) when fewer rows were
deleted than ids were sent.

## Dependencies between modules

Allowed direction (also defined in the `MODULES` constant of the
architecture test):

```text
Secrets  ──>  Categories  ──>  Identity

LegacyImport  ──>  Secrets, Categories, Identity   (no module depends on LegacyImport)
```

-   A module may depend only on the modules listed for it ✅. No cycles.
-   From an allowed module, only its **public parts** may be used:
    `Models/` and `Actions/`. `Controllers/`, `Requests/`, `Policies/`,
    and `routes.php` are internal ✅.

When a module needs data owned by another module, it calls that
module's **Action** instead of querying its model itself. For example,
the secret form needs the user's categories for its select box:

```php
// Secrets\Controllers\SecretController
public function create(Request $request, ListCategoryOptions $listCategoryOptions): Response
{
    return Inertia::render('Secrets/Create', [
        'categories' => $listCategoryOptions->handle($user),   // list<array{id, name}>
    ]);
}
```

The owning module decides how its data is queried and which fields
leave it. Using another module's **model** directly is allowed where an
Action would add nothing: in a relation (`Secret::category()`) or in a
validation rule (`Rule::exists(Category::class, ...)`).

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

Shared code is grouped by technical topic:

| Class                                | Used by                          | Purpose                                          |
|--------------------------------------|----------------------------------|--------------------------------------------------|
| `App\Shared\Database\LikePattern`    | `ListCategories`, `ListSecrets`  | Escapes a search term for `whereLike()`.         |
| `App\Shared\Database\AlphabeticalOrder` | the `List…` actions of Categories and Secrets | `ORDER BY` expression with the `hu-x-icu` collation (D23). |

It was moved to Shared when the second module (Secrets) needed it;
until then it was a private method of `ListCategories`.

## Outside the modules

| Item                   | Location                                   | Reason                                                          |
|------------------------|--------------------------------------------|-----------------------------------------------------------------|
| Migrations, factories, seeders | `database/`                        | Laravel tooling (`make:migration`, factory discovery) works there by default. |
| React pages            | `resources/js/pages/{Module}/`             | Vite and the Inertia page resolver work from `resources/js`.    |
| Shared React code      | `resources/js/components`, `layouts`, `lib`, `types` | Used across pages (see below).                          |
| Tests                  | `tests/Feature/{Module}/`, `tests/Unit/{Module}/` | `tests/Pest.php` and `phpunit.xml` are configured for these directories. Tests that touch the database add `uses(RefreshDatabase::class)` per file. They run against the PostgreSQL database `access_manager_test` (D13). Helpers shared by several test files (e.g. `inBrowser()` for multi-browser session tests) are in `tests/Pest.php`. |

### Frontend code outside pages

| Folder        | Contains                                                  | Example                                   |
|---------------|-----------------------------------------------------------|-------------------------------------------|
| `pages/`      | Inertia pages only — every file is resolved as a page     | `pages/Secrets/Show.tsx`                  |
| `components/` | React components used by more than one page               | `Pagination`, `SecretForm`, `CopyButton`, `SelectionBar` |
| `layouts/`    | Page layouts                                              | `AppLayout`                               |
| `hooks/`      | React hooks used by more than one page                    | `useSelection`                            |
| `lib/`        | Plain TypeScript functions, no React                      | `generatePassword`, `fetchJson`           |
| `types/`      | Shared type declarations                                  | `Paginated<T>`, shared Inertia props      |

**Forms shared by create and edit** are a component that only renders
the fields (`SecretForm`). Each page keeps its own `useForm()` and
passes `data`, `setData`, `errors`, and `processing` down, so the create
page can `post()` and the edit page can `put()`. Form fields are strings
(`category_id: ''` for "no category"); the server turns empty strings
into `null`.

## Logging and errors

**Never written to the log** (`storage/logs`) or to the `security_events`
table:

-   user passwords, secret fields (`password`, `notes`, `username`),
    password reset tokens, session ids, `APP_KEY`;
-   the whole request input (`$request->all()`), which can contain any
    of the above;
-   an email address that does not belong to an existing user (users
    sometimes type their password into the email field).

Log ids instead (`user_id`, `secret_id`). Laravel's `dontFlash` list
keeps `password`, `password_confirmation`, and `current_password` out of
the old input sent back after a validation error.

**Stack traces** contain no argument values:
`zend.exception_ignore_args = On` in `docker/php/app.ini`. Otherwise a
failing `$secret->password = '…'` would write the beginning of the
password into the log (`Model->__set('password', '…')`).
`tests/Unit/PhpConfigurationTest.php` checks the setting.

**Security events** (D19) are recorded by the Identity module, not by
calling a logger in controllers: `Listeners/RecordSecurityEvents` is an
event subscriber, registered with `Event::subscribe()` in
`IdentityServiceProvider`, for the authentication events of Laravel and
Fortify (`Login`, `Failed`, `Logout`, `Registered`, `PasswordReset`,
`PasswordUpdatedViaController`). It stores them with the
`RecordSecurityEvent` Action. Two details:

-   `Failed` carries the typed credentials (`$event->credentials`); only
    `$event->user` is used.
-   Fortify fires `Lockout` only with its own throttling, which the
    named `login` limiter replaces (D18); the limiter's `response()`
    fires it.

**Error pages** (D20): `bootstrap/app.php` renders the `Error` Inertia
page for 403, 404, 500, and 503 when debug mode is off and the request
does not expect JSON, keeping the status code. `Route::fallback()` in
`routes/web.php` sends unknown URLs through the `web` group, so the 404
page also has the session and the shared props (logged-in user).

## Scheduled tasks

The `scheduler` container runs `php artisan schedule:work`, which
starts the due tasks every minute. A module registers its own tasks in
its service provider:

```php
$this->callAfterResolving(Schedule::class, function (Schedule $schedule) {
    $schedule->command(PruneCommand::class, ['--model' => [SecurityEvent::class]])->daily();
});
```

`model:prune` looks for prunable models only in `app/Models` by default,
so module models are named with `--model`. A model is prunable with the
`Prunable` or `MassPrunable` trait and a `prunable()` query.
`php artisan schedule:list` shows every task.

## Legacy import

The `LegacyImport` module imports the legacy data once (D21). It has no
routes, only the `legacy:import` command, and no other module depends
on it, so it can be removed when it is no longer needed.

```text
ImportLegacyDataCommand
  ReadLegacyData    reads the legacy tables (connection "legacy", the legacy-db container) → LegacyData
  PlanLegacyImport  decrypts and maps the rows, collects errors and warnings, writes nothing → ImportPlan
  ImportLegacyData  writes an ImportPlan without errors into an empty database, in one transaction
```

-   Reading, planning, and writing are separate, so the tests need no
    MariaDB: they build `LegacyData` from rows encrypted like the legacy
    app did (`legacyEncrypt()`, `legacyFields()` in `tests/Pest.php`),
    and the dry run shows exactly the plan the import would write.
-   `LegacyDecrypter` reads the legacy format; `SecretFieldsMapper`
    turns the free-form fields into `username`, `password`, and `notes`.
-   The plan holds decrypted values. They are never printed: errors and
    warnings name rows by legacy id, and the decrypted fields of
    `PlannedSecret` are `#[SensitiveParameter]`, so stack traces do not
    show them either.
-   Secrets are saved through the `Secret` model, so the import encrypts
    them with `SECRETS_KEY` like the forms do.

## Application shell: maintenance commands

Artisan commands that use several modules live in
`app/Console/Commands/` (found by Laravel automatically). They do the
work through the Actions of the owning modules; reading another module's
model (e.g. counting a user's secrets) is allowed here, because the
shell may depend on any module (D22).

| Command | Actions |
|---------|---------|
| `users:prune-orphans [--dry-run]` | `Secrets/PruneOrphanedSecrets`, `Categories/PruneOrphanedCategories`, `Identity/PruneOrphanedAuthRecords` |
| `users:delete {email} [--force]` | `Identity/DeleteUser` |

## Application shell: global middleware

`bootstrap/app.php` appends `App\Http\Middleware\SetSecurityHeaders` to
**every** response (`X-Frame-Options`, `Content-Security-Policy:
frame-ancestors 'none'`, `X-Content-Type-Options`, `Referrer-Policy`).
It is global rather than part of the `web` group: Laravel reorders route
middleware by priority, so `auth` would run before it and its redirect
to the login page would miss the headers; 404 pages are outside every
route group. In production nginx serves the static files itself and adds
the same headers to them (`docker/prod/security-headers.conf`).

`bootstrap/app.php` also trusts the `X-Forwarded-For` and
`X-Forwarded-Proto` headers of the proxies listed in
`config/trustedproxy.php` (the Docker network and Cloudflare), so
`$request->ip()` is the client's address behind Cloudflare and the
Synology reverse proxy. Host and port are not taken from headers.

## Application shell: shared Inertia props

`App\Http\Middleware\HandleInertiaRequests::share()` sends to every page:

| Prop        | Content                                                      |
|-------------|--------------------------------------------------------------|
| `appName`   | `config('app.name')`                                         |
| `auth.user` | `id`, `name`, `email` of the logged-in user, or `null`. Fields are listed explicitly — props are visible in the page HTML. |
| `status`    | The session `status` flash message (e.g. from Fortify), or `null` |
| `sessionLifetime` | Seconds until the session expires without a request, for the header timer (D7); `null` for guests |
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
-   Action, Controller, Policy, and Form Request naming; Form Requests
    extend `FormRequest`; Actions do not use the HTTP layer;
-   `#[UseFactory]` on module models and `#[UseModel]` on factories;
-   Pest `php` and `security` presets (no `var_dump`, `die`, `md5`,
    `rand`, `str_shuffle`, `eval`, …);
-   no `dd`, `ddd`, or `env()` in application code (`env()` belongs in
    `config/` only).

Pest's `laravel` preset is intentionally not used: it assumes the
default layer-based structure (providers only in `App\Providers`,
controllers only in `App\Http\Controllers`, models only in
`App\Models`) and conflicts with the module layout.
