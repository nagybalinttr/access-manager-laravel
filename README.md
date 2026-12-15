# Access Manager

A modern rewrite of the legacy Access Manager application, built as a
modular Laravel monolith.

The project is intended both as a maintainable replacement for the
legacy application and as a practical learning project for modern PHP,
Laravel, Docker, PostgreSQL, React, and Inertia.js.

> **Project status:** Planning\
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
  CI                     GitHub Actions

Versions should be pinned and verified when the project is scaffolded.
Laravel 13 requires PHP 8.3 or newer; review official compatibility
requirements before upgrading dependencies.

## Architecture

The application will start as a **modular monolith**: one Laravel
application and one deployable unit, organised around business
capabilities.

Initial candidate modules:

-   **Identity** --- authentication-related capabilities such as
    registration, login, logout, password reset, and email verification.
-   **User Management** --- user profiles and user administration.
-   **Categories** --- category-related functionality found in the
    legacy application.
-   **Search** --- search and filtering capabilities.

These are provisional boundaries. They must be validated against the
legacy source code, SQL schema, and actual business rules before
implementation.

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

### Suggested backend layout

The exact structure will be confirmed during the foundation phase. A
possible starting point is:

``` text
app/
├── Modules/
│   ├── Identity/
│   │   ├── Actions/
│   │   ├── Controllers/
│   │   ├── Requests/
│   │   ├── Models/
│   │   ├── Policies/
│   │   └── routes.php
│   ├── UserManagement/
│   ├── Categories/
│   └── Search/
├── Shared/
│   ├── Contracts/
│   ├── Exceptions/
│   └── Support/
└── Providers/
```

This is a guide, not a requirement to create every directory
immediately. Add structure when the module needs it.

### Frontend organisation

Inertia will connect Laravel routes and controllers to React page
components. A separate frontend application and public REST API are not
planned for the initial version.

Suggested frontend layout:

``` text
resources/js/
├── components/
│   ├── ui/
│   └── shared/
├── layouts/
├── pages/
│   ├── Auth/
│   ├── Users/
│   ├── Categories/
│   └── Search/
├── hooks/
└── types/
```

Use shared components for genuinely reusable UI. Keep page-specific
components close to the relevant feature where practical.

## Development environment

The local environment runs entirely in Docker Compose. No PHP, Composer,
or Node.js installation is required on the host.

### Services

| Service    | Responsibility                         | Host port |
|------------|----------------------------------------|-----------|
| `nginx`    | HTTP entry point, proxies to PHP-FPM   | 8080      |
| `app`      | PHP 8.3 FPM, Laravel, Composer         | –         |
| `database` | PostgreSQL 17 (`postgres_data` volume) | 5432      |
| `node`     | Vite dev server (`npm run dev`)        | 5173      |

The Laravel application lives in `src/`, which is mounted into the
`app`, `nginx`, and `node` containers.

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
| Production asset build     | `docker compose exec node npm run build`            |
| Reset the database         | `docker compose exec app php artisan migrate:fresh` |

Use `exec` for running containers. If the `node` container is not
running, use `docker compose run --rm node <command>` instead.

`docker compose down -v` also deletes the `postgres_data` volume and
therefore the local database.

### Troubleshooting

-   **Page loads without styles or JavaScript:** check that the `node`
    container is running (`docker compose ps`) and that
    `src/public/hot` contains `http://localhost:5173`.
-   **Database connection refused:** `DB_HOST` in `src/.env` must be
    `database` (the service name), not `127.0.0.1`.
-   **Port already in use:** another local service is using 8080,
    5432, or 5173. Stop it or change the port mapping in
    `docker-compose.yml`.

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

The exact roles, permissions, resources, and access rules must be
established by analysing the legacy application. Do not assume that a
simple user/profile model is sufficient.

## Testing and quality

The project should include automated checks from the beginning:

-   Pest tests for unit and feature behaviour.
-   Tests for authentication and authorization boundaries.
-   Tests for important module use cases.
-   Laravel Pint for formatting.
-   Larastan / PHPStan for static analysis.
-   CI checks through GitHub Actions.

Tests should focus on observable behaviour and business rules rather
than mirroring implementation details.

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

## Current status and open questions

The following items remain to be confirmed before detailed domain
design:

-   Review the legacy repository and its actual feature behaviour.
-   Inspect the legacy `adatok.sql` database dump and related schema.
-   Confirm what the application manages: users, categories, roles,
    permissions, resources, or other access-control concepts.
-   Define module boundaries and ownership.
-   Confirm the initial authentication and authorization requirements.
-   Decide whether any legacy data needs to be migrated.

## Documentation

-   [Development Roadmap](ROADMAP.md) --- implementation phases,
    deliverables, and acceptance criteria.
