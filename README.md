# Access Manager

A modern rewrite of the legacy Access Manager application, built as a
modular Laravel monolith.

The project is intended both as a maintainable replacement for the
legacy application and as a practical learning project for modern PHP,
Laravel, Docker, PostgreSQL, React, and Inertia.js.

> **Project status:** Phase 6 --- Legacy data import\
> **Architecture:** Modular monolith\
> **Frontend:** Inertia.js + React + TypeScript\
> **Database:** PostgreSQL

## Goals

-   Replace the legacy implementation with a modern PHP 8.3+ and Laravel
    application.
-   Preserve the relevant business capabilities of the legacy
    application while improving its structure and maintainability.
-   Use clear module boundaries without introducing unnecessary
    architectural complexity.
-   Build a responsive, maintainable user interface with React and
    Inertia.js.
-   Run the application consistently in a Docker-based development
    environment.
-   Establish automated testing, static analysis, and code-quality
    checks from the beginning.

## Technology stack

  Area                   Technology
  ---------------------- --------------------
  Language               PHP 8.3+
  Backend framework      Laravel 13
  Frontend integration   Inertia.js
  Frontend               React + TypeScript
  Styling                Tailwind CSS
  Build tooling          Vite
  Database               PostgreSQL
  Local environment      Docker Compose
  Web server             Nginx
  PHP runtime            PHP-FPM
  Automated tests        Pest
  Code formatting        Laravel Pint
  Static analysis        Larastan / PHPStan

Versions should be pinned and verified when the project is scaffolded.
Laravel 13 requires PHP 8.3 or newer; review official compatibility
requirements before upgrading dependencies.

## Architecture

The application will start as a **modular monolith**: one Laravel
application and one deployable unit, organised around business
capabilities.

Modules:

-   **Identity** --- registration, login, logout, inactivity logout
    (with a countdown in the header and a warning before expiry),
    profile editing, and password change.
-   **Categories** --- the user's own categories for organising secrets,
    including search. Opening a category shows its secrets with every
    field, as in the legacy app.
-   **Secrets** --- the user's own secrets, stored encrypted, with
    search, category filter, and a password generator.

Dependency direction: Secrets → Categories → Identity. The boundaries
and the decisions behind them are documented in
[docs/domain.md](docs/domain.md).

### Module design principles

-   Keep code belonging to a business capability together.
-   Make module entry points explicit.
-   Avoid direct access to another module's internal implementation.
-   Use Laravel conventions where they are sufficient.
-   Introduce interfaces, repositories, events, or domain services only
    when they solve a real dependency or business-logic problem.
-   Do not create a service/repository/interface trio for every model by
    default.
-   Keep controllers focused on HTTP concerns.
-   Put individual application use cases in focused Actions when that
    improves clarity and testability.
-   Keep validation of HTTP input in Form Request classes.
-   Use Policies and Gates for authorization.
-   Prefer database constraints and transactions for data integrity.

### Backend layout

``` text
app/
├── Modules/          business modules (Identity, Categories, Secrets)
│   └── Categories/   reference implementation
├── Shared/           technical code used by ≥ 2 modules
├── Http/             application shell: middleware, shared Inertia props
└── Providers/        application shell: service providers
```

Module structure, naming, dependency rules, and the checklist for adding
a module are documented in [docs/modules.md](docs/modules.md). The rules
are enforced by architecture tests.

### Frontend organisation

Inertia connects Laravel routes and controllers to React page
components. A separate frontend application and public REST API are not
planned for the initial version.

Frontend layout (pages are grouped by module):

``` text
resources/js/
├── components/       React components used by several pages
├── layouts/
├── lib/              plain TypeScript functions (e.g. the password generator)
├── pages/            Inertia pages only
│   ├── Identity/
│   ├── Categories/
│   └── Secrets/
└── types/
```

Use shared components for genuinely reusable UI. Keep page-specific
components close to the relevant feature where practical. Details are in
[docs/modules.md](docs/modules.md).

## Development environment

The local environment runs entirely in Docker Compose. No PHP, Composer,
or Node.js installation is required on the host.

### Services

| Service    | Responsibility                         | Host port |
|------------|----------------------------------------|-----------|
| `nginx`    | HTTP entry point, proxies to PHP-FPM   | 8080      |
| `app`      | PHP 8.3 FPM, Laravel, Composer         | –         |
| `scheduler`| Laravel scheduler (`schedule:work`)    | –         |
| `database` | PostgreSQL 17 (`postgres_data` volume) | 5432      |
| `node`     | Vite dev server (`npm run dev`)        | 5173      |
| `legacy-db`| MariaDB 10.11 with the legacy dump, only for the import; starts only with `--profile legacy`, data in memory | – |

The Laravel application lives in `src/`, which is mounted into the
`app`, `scheduler`, `nginx`, and `node` containers. `app` and
`scheduler` use the same image, built from `docker/php/Dockerfile`; PHP
settings are in `docker/php/app.ini`. After a change in `docker/php/`,
rebuild them: `docker compose up -d --build app scheduler`.

### Prerequisites

-   Docker with Docker Compose v2
-   Free host ports: 8080, 5432, 5173

### First-time setup

```bash
# 1. Docker Compose settings (database credentials)
cp .env.example .env

# 2. Laravel settings – DB_* values must match the root .env
cp src/.env.example src/.env

# 3. Build and start the containers
docker compose up -d --build

# 4. Install PHP dependencies and prepare the application
docker compose exec app composer install
docker compose exec app php artisan key:generate

# 5. Encryption key of the secrets: put the printed value into
#    SECRETS_KEY in src/.env
docker compose exec app php artisan key:generate --show

# 6. Create the tables
docker compose exec app php artisan migrate
```

The `node` container installs npm dependencies and starts Vite
automatically. Open <http://localhost:8080>.

> Do not use `composer setup` from `src/composer.json`: it runs `npm`
> inside the `app` container, which has no Node.js. Frontend
> dependencies are handled by the `node` container.

### Common commands

| Task                       | Command                                             |
|----------------------------|-----------------------------------------------------|
| Start / stop               | `docker compose up -d` / `docker compose down`      |
| Follow Vite logs           | `docker compose logs -f node`                       |
| Artisan                    | `docker compose exec app php artisan <command>`     |
| Composer                   | `docker compose exec app composer <command>`        |
| npm (add a package)        | `docker compose exec node npm install <package>`    |
| Run tests (Pest)           | `docker compose exec app php artisan test`          |
| Format code (Pint)         | `docker compose exec app ./vendor/bin/pint`         |
| Check formatting only      | `docker compose exec app ./vendor/bin/pint --test`  |
| Static analysis (Larastan) | `docker compose exec app composer analyse`          |
| TypeScript type check      | `docker compose exec node npm run typecheck`        |
| Security audit (PHP)       | `docker compose exec app composer audit`            |
| Security audit (npm)       | `docker compose exec node npm audit`                |
| Production asset build     | `docker compose exec node npm run build`            |
| Reset the database         | `docker compose exec app php artisan migrate:fresh` |
| List scheduled tasks       | `docker compose exec app php artisan schedule:list` |
| Delete a user and their data | `docker compose exec app php artisan users:delete <email>` |
| Delete records of deleted users | `docker compose exec app php artisan users:prune-orphans [--dry-run]` |
| Read sent emails (log mailer) | `docker compose exec app tail -n 80 storage/logs/laravel.log` |

Use `exec` for running containers. If the `node` container is not
running, use `docker compose run --rm node <command>` instead.

`docker compose down -v` also deletes the `postgres_data` volume and
therefore the local database.

### Changing the secrets key

The username, password, and notes of a secret are encrypted with
`SECRETS_KEY`, not `APP_KEY` (D5 in [docs/domain.md](docs/domain.md)).
`SECRETS_PREVIOUS_KEYS` is **empty** in normal operation; it is only
used while the key is being changed. To change the key, edit
`src/.env` as follows:

1.  Move the current `SECRETS_KEY` value to `SECRETS_PREVIOUS_KEYS`.
2.  Generate a new key and put it into `SECRETS_KEY`:
    `docker compose exec app php artisan key:generate --show`.
    Secrets encrypted with the old key can still be read now.
3.  Re-encrypt every secret with the new key:
    `docker compose exec app php artisan secrets:reencrypt`.
    It runs in one transaction: if a secret cannot be decrypted,
    nothing is changed. Running it again changes nothing
    (`0 secret(s) re-encrypted`).
4.  Empty `SECRETS_PREVIOUS_KEYS` again and check that the secrets
    can still be opened.

Do not leave an old key in `SECRETS_PREVIOUS_KEYS`: while it is there,
a leaked old key can still decrypt the secrets. Several old keys can
be listed separated by commas (`base64:…,base64:…`); this is only
needed if a change was started again before step 3 was run. Losing
`SECRETS_KEY` makes every secret unreadable, so keep it outside the
database as well.

### Importing legacy data

`php artisan legacy:import` imports the users, categories, and secrets
of the legacy application once, into an **empty** database (D21 in
[docs/domain.md](docs/domain.md)). The dump contains real data and can
be decrypted with the legacy key: never commit it (`legacy/` is
gitignored), and delete it afterwards.

1.  Dump the three legacy tables on the legacy server. If the legacy
    database runs in Docker:

    ```bash
    sudo docker exec <container> sh -c 'MYSQL_PWD="${MARIADB_ROOT_PASSWORD:-$MYSQL_ROOT_PASSWORD}" mariadb-dump -uroot --default-character-set=utf8mb4 --single-transaction <database> users categories passwords' > dump.sql
    ```

    Copy it to `legacy/dump.sql` in this repository (for example
    `ssh <server> 'cat dump.sql' > legacy/dump.sql`), then delete it
    on the server.
2.  Put the legacy key (`SECRETKEY` in the legacy
    `application/helpers/crypt.php`, 64 hexadecimal characters) into
    `LEGACY_SECRET_KEY` in `src/.env`.
3.  Empty the database. **This deletes every user, category, and
    secret:** `docker compose exec app php artisan migrate:fresh`.
4.  Start the legacy database; it loads every `.sql` file of `legacy/`:
    `docker compose --profile legacy up -d --wait legacy-db`.
5.  Check the data without writing anything:
    `docker compose exec app php artisan legacy:import --dry-run`.
    Errors stop the import; warnings are rows left out (categories and
    secrets without an existing owner) or secrets imported with an empty
    password (no password field; everything is in the notes). A user without an email address
    gets one with `--email=username:address` (repeatable).
6.  Import, with the same options:
    `docker compose exec app php artisan legacy:import --email=…`.
7.  Clean up: `docker compose --profile legacy rm -sf legacy-db`,
    delete `legacy/dump.sql`, and remove `LEGACY_SECRET_KEY` from
    `src/.env`.
8.  Imported users have no usable password: each of them sets one with
    "Forgot your password?" on the login page. In development the reset
    link is in the log (see "Read sent emails" above).

### Production deployment

The app runs on a Synology NAS as its own Docker Compose stack. Building
the production images and deploying them is described in
[`deploy/nas/README.md`](deploy/nas/README.md); the plan and its progress
in [`docs/deployment-plan.md`](docs/deployment-plan.md).

### Troubleshooting

-   **Page loads without styles or JavaScript:** check that the `node`
    container is running (`docker compose ps`) and that
    `src/public/hot` contains `http://localhost:5173`.
-   **Database connection refused:** `DB_HOST` in `src/.env` must be
    `database` (the service name), not `127.0.0.1`.
-   **Port already in use:** another local service is using 8080,
    5432, or 5173. Stop it or change the port mapping in
    `docker-compose.yml`.
-   **Tests fail with `database "access_manager_test" does not exist`:**
    the test database is created by `docker/postgres/create-test-database.sql`
    only when the `postgres_data` volume is new. For an older volume,
    create it once:
    `docker compose exec database createdb -U access_manager access_manager_test`.

## Database

PostgreSQL is the selected database.

The new schema must be designed from the legacy SQL schema and confirmed
business requirements. Do not copy the legacy schema blindly.

Database design should consider:

-   Primary and foreign keys.
-   Unique and check constraints.
-   Appropriate indexes.
-   Referential actions and deletion behaviour.
-   Transactions for multi-step writes.
-   Appropriate timestamp and timezone handling.
-   PostgreSQL-specific features only where they provide a clear
    benefit.

All schema changes must be managed through Laravel migrations. Seeders
and factories should provide repeatable development and test data.

## Authentication and authorization

Use Laravel's supported authentication ecosystem rather than
implementing password handling and session security from scratch.

Authentication and authorization are separate concerns:

-   Authentication establishes who the user is.
-   Authorization determines what the user is allowed to do.

Authentication is provided by **Laravel Fortify** (headless) with
React/Inertia pages in the Identity module: registration, login,
logout, password reset by email, profile editing, and password change.
Users are logged out after 15 minutes of inactivity; there is no
"Remember me". See [docs/domain.md](docs/domain.md) (D7, D10--D12).

There are no roles: every user has the same capabilities. The core
authorization rule is ownership --- a user may access only their own
categories and secrets. Enforce it with Policies and cover it with
tests.

## Testing and quality

The project should include automated checks from the beginning:

-   Pest tests for unit and feature behaviour.
-   Tests for authentication and authorization boundaries.
-   Tests for important module use cases.
-   Laravel Pint for formatting.
-   Larastan / PHPStan for static analysis.

Tests should focus on observable behaviour and business rules rather
than mirroring implementation details.

Tests run inside the `app` container against a separate PostgreSQL
database, `access_manager_test` (configured in `src/phpunit.xml`). Each
test runs in a transaction that is rolled back, so the development
database is never touched. PostgreSQL is used instead of in-memory
SQLite because constraints and queries must behave as in production
(see D13 in [docs/domain.md](docs/domain.md)).

### Dependency updates

Dependencies are checked and updated manually; there is no CI and no
Dependabot. Run `composer audit` and `npm audit`:

-   when a phase is finished and before a release;
-   about once a month in between.

When an audit reports a vulnerability, update within the existing
version constraints (`composer update`, `npm update`), then run the
tests, Larastan, Pint, the type check, and both audits again. Major
version upgrades are separate, planned changes.

## Development workflow

1.  Discuss the requirement and expected behaviour.
2.  Identify the owning module and affected boundaries.
3.  Choose the simplest Laravel-native solution that meets the
    requirement.
4.  Implement the change with appropriate validation and authorization.
5.  Add or update automated tests.
6.  Run formatting, tests, and static analysis.
7.  Review the change and document relevant decisions.

This is also a learning project: implementation should be understood and
written incrementally, not generated as a complete application in one
step.

## Current status

Phases 0--5 and 7 are complete: project foundation, module structure,
authentication (Identity), category management (Categories), encrypted
secret management (Secrets), and security and quality hardening (see
[docs/security.md](docs/security.md)). Phase 6 (legacy data import) is
implemented (`legacy:import`, see "Importing legacy data"); importing
the real legacy data is the remaining task. See the
[roadmap](ROADMAP.md) for the current phase.

## Documentation

-   [Development Roadmap](ROADMAP.md) --- implementation phases,
    deliverables, and acceptance criteria.
-   [Domain and module decisions](docs/domain.md) --- purpose,
    glossary, modules, and design decisions.
-   [Module conventions](docs/modules.md) --- structure, naming,
    dependency rules, and how to add a module.
-   [Security and quality](docs/security.md) --- security requirements
    and their tests, checklist for changes, known limitations, and the
    findings of the Phase 7 review.
-   [Legacy feature list](docs/legacy-feature-list.md) --- features
    found in the legacy application.
