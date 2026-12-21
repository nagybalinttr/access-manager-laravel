# Development Roadmap

Implementation plan for the modern Access Manager rewrite.

> **Current status:** Phase 5\
> **Approach:** Incremental delivery\
> **Architecture:** Modular monolith

The roadmap is intentionally staged. Later phases may be adjusted after
the legacy codebase, database schema, and business rules have been
analysed.

## Working principles

-   Build a working, testable increment in each phase.
-   Understand the legacy behaviour before replacing it.
-   Keep module boundaries aligned with business capabilities.
-   Prefer Laravel-native features over custom infrastructure.
-   Avoid speculative abstractions and premature optimisation.
-   Add tests alongside functionality, not as a final cleanup task.
-   Record important architectural decisions when they are made.

## Phase 0 --- Legacy discovery and requirements

**Goal:** Understand what the existing application does and what must be
preserved.

### Tasks

-   [X] Review the legacy repository structure and application entry
    points.
-   [X] Run the legacy application locally if practical.
-   [X] Inventory existing screens and user workflows.
-   [X] Inspect the legacy SQL dump (`adatok.sql`) and identify tables,
    keys, indexes, and relationships.
-   [X] Identify MySQL-specific SQL, data types, and behaviours.
-   [X] Document authentication and password-management behaviour.
-   [X] Document user/profile and category behaviour.
-   [X] Identify search behaviour and filtering rules.
-   [X] Identify roles, permissions, protected resources, or other
    access-control concepts, if present.
-   [X] Separate required functionality from obsolete or unused
    functionality.
-   [X] Create an initial domain glossary and feature list.

### Deliverables

-   Legacy feature inventory --- [docs/legacy-feature-list.md](docs/legacy-feature-list.md).
-   Legacy schema notes, confirmed requirements, module boundaries, and
    data migration decision --- [docs/domain.md](docs/domain.md).

### Exit criteria

The core purpose of Access Manager and the functionality required in the
rewrite are understood. The proposed modules are supported by evidence
from the legacy application rather than assumptions.

------------------------------------------------------------------------

## Phase 1 --- Project foundation

**Goal:** Create a reproducible Laravel development environment.

### Tasks

-   [X] Create the new repository or initialise the rewrite branch.
-   [X] Create a Laravel 13 application using PHP 8.3 or newer.
-   [X] Add Docker Compose configuration.
-   [X] Configure Nginx.
-   [X] Add PostgreSQL and a persistent database volume.
-   [X] Configure environment variables and an `.env.example`.
-   [X] Verify Laravel can connect to PostgreSQL.
-   [X] Install and configure Inertia.js, React, and TypeScript.
-   [X] Configure Vite and Tailwind CSS.
-   [X] Add a basic application layout and health-check route.
-   [X] Add Laravel Pint.
-   [X] Add Pest and verify a test can run.
-   [X] Add Larastan / PHPStan with an initial practical baseline.
-   [X] Document setup and common Docker commands in the README.

### Deliverables

-   Application starts using the documented Docker workflow.
-   Laravel connects to PostgreSQL.
-   Inertia renders a basic React page.
-   Automated tests and code formatting run locally.

### Exit criteria

A new developer can follow the README and start the application without
undocumented local dependencies.

------------------------------------------------------------------------

## Phase 2 --- Modular application structure

**Goal:** Establish module registration and conventions without
overengineering.

### Tasks

-   [X] Create the initial `app/Modules` structure.
-   [X] Decide how module route files are registered.
-   [X] Define module naming and folder conventions.
-   [X] Define rules for module-to-module dependencies.
-   [X] Decide how shared code is reviewed and placed in `app/Shared`.
-   [X] Add an example module with one route, controller, Action, and
    test (the first slice of the Categories module).
-   [X] Add architecture tests or dependency checks where useful.
-   [X] Document the conventions.

### Deliverables

-   Working module registration.
-   Written module-boundary rules.
-   One example feature implemented using the agreed conventions.

### Exit criteria

A new feature can be added to a module consistently, and module
dependencies are understandable.

------------------------------------------------------------------------

## Phase 3 --- Identity

**Goal:** Implement secure authentication and profile management using
Laravel-supported components.

### Tasks

-   [X] Select and install the appropriate Laravel authentication
    backend (e.g. Fortify) with React/Inertia pages.
-   [X] Implement registration.
-   [X] Implement login and logout.
-   [X] Implement password reset, if required.
-   [X] Implement profile editing (name, email).
-   [X] Implement password change.
-   [X] Log users out after 15 minutes of inactivity (D7).
-   [X] Configure session and password security.
-   [X] Add authentication and profile feature tests.
-   [X] Verify guest and authenticated route behaviour.

### Deliverables

-   Working authentication and profile flows.
-   React/Inertia authentication and profile pages.
-   Automated tests for the main authentication scenarios.

### Exit criteria

Authentication works end-to-end and is covered by tests. No custom
password cryptography or unnecessary replacement of Laravel security
mechanisms is introduced.

------------------------------------------------------------------------

## Phase 4 --- Categories

**Goal:** Let users organise their secrets into their own categories.

### Tasks

-   [X] Decide whether tests should run against PostgreSQL instead of
    in-memory SQLite once PostgreSQL-specific constraints are used.
-   [X] Design the category schema (owned by a user).
-   [X] Implement migrations, models, factories, and seeders.
-   [X] Implement category listing with pagination.
-   [X] Implement create, edit, and delete.
-   [X] Implement category search.
-   [X] Add Form Request validation and Policies (users access only
    their own categories).
-   [X] Add tests for validation, ownership, and search.
-   [X] Implement the corresponding Inertia pages.

### Deliverables

-   Category workflows.
-   Tested ownership rules and database constraints.

### Exit criteria

Users can manage only their own categories, and the behaviour is covered
by tests.

------------------------------------------------------------------------

## Phase 5 --- Secrets

**Goal:** Let users store, view, and manage their secrets securely.

### Tasks

-   [X] Design the secret schema: `user_id`, optional `category_id`
    (D1, D2), fixed fields (D3).

**Step 1 — Data layer**

-   [X] Implement migrations, models, factories, and seeders.
-   [X] Encrypt sensitive fields at rest with `encrypted` casts (D5).
-   [X] Add tests for encryption, ownership constraints, and category
    deletion behaviour (D1).

**Step 2 — Viewing secrets**

-   [X] Register the Secrets module (provider, registration, routes)
    together with its first route.
-   [X] Implement secret listing with pagination and category filter.
-   [X] Implement the secret page with reveal/hide and
    copy-to-clipboard.
-   [X] Add tests for listing, filtering, and ownership.

**Step 3 — Managing secrets**

-   [X] Implement create, edit, and delete.
-   [X] Add Form Request validation and Policies (users access only
    their own secrets).
-   [X] Implement the secret generator in the browser (D8).
-   [X] Add tests for validation and ownership.

**Step 4 — Documentation**

-   [X] Update the documentation with the Phase 5 conventions.

### Deliverables

-   Secret workflows.
-   Encrypted storage of sensitive fields.
-   Tests for ownership and encryption.

### Exit criteria

Users can manage only their own secrets, sensitive fields are never
stored in plain text, and deleting a category does not delete secrets.

------------------------------------------------------------------------

## Phase 6 --- Legacy data import

**Goal:** Move the users, categories, and secrets of the legacy
application into the new one (D21; D9 replaced on 2026-12-21).

### Tasks

-   [X] Inspect the live legacy database: MariaDB 10.11, same schema as
    `install/sample.sql`, users without an email address.

**Step 1 — Infrastructure**

-   [X] Temporary `legacy-db` container (MariaDB 10.11, Compose profile
    `legacy`, data in memory, no published port), loading `legacy/`.
-   [X] `legacy` database connection and `pdo_mysql` in the PHP image.
-   [X] Keep the dump out of the repository (`/legacy/` in
    `.gitignore`).

**Step 2 — Reading the legacy format**

-   [X] Create the LegacyImport module and its dependency rules.
-   [X] Decrypt the legacy format (AES-256-CBC, zero padding) and the
    free-form fields; decode `htmlentities()`; detect a wrong key.
-   [X] Test with generated legacy data; check against the real mcrypt
    output of `install/sample.sql`.

**Step 3 — Mapping and import**

-   [X] Map users, categories, and secrets (D21); report errors and
    warnings by legacy id only.
-   [X] Import into an empty database in one transaction.
-   [X] Add tests for the mapping rules, errors, and rollback.

**Step 4 — Command**

-   [X] `legacy:import` with `--dry-run` and `--email=username:address`.
-   [X] Clear messages for a missing key, an unreachable legacy
    database, and a database that is not empty.

**Step 5 — Documentation**

-   [X] D21 in [docs/domain.md](docs/domain.md); module, security, and
    README updates.

**Step 6 — Importing the real data**

-   [X] Dump the legacy database, run the dry run, and import
    (2026-12-21: 5 users, 53 categories, 125 secrets; 3 categories and
    1 secret of a deleted user left out; 5 secrets without a password
    field imported with an empty password).
-   [ ] Every imported user sets a new password.
-   [X] Delete the dump, the legacy key, and the `legacy-db` container.

### Deliverables

-   `php artisan legacy:import` with a dry run.
-   The legacy data in the new application.

### Exit criteria

Every legacy user, category, and secret is imported or reported, no
decrypted value is printed or committed, and the dump and the legacy key
are removed after the import.

------------------------------------------------------------------------

## Phase 7 --- Security and quality hardening

**Goal:** Improve confidence in the application before release.

### Tasks

The checks (Pest, Larastan, Pint, tsc) run locally in the Docker
containers; no CI pipeline is planned.

**Step 1 — Security review**

-   [X] Review authentication and authorization paths.
-   [X] Check mass-assignment protection and input validation.
-   [X] Review secret encryption and `APP_KEY` handling (key rotation,
    `APP_PREVIOUS_KEYS`).
-   [X] Review CSRF, session, and cookie settings.
-   [X] Review database constraints and transaction boundaries.

**Step 2 — Decisions and fixes**

-   [X] Decide on user enumeration: the password reset form reveals
    whether an email is registered (registration does too).
-   [X] Decide whether the server should ignore a manually sent
    `remember` flag on login (the UI no longer offers it, D7).
-   [X] Consider two-factor authentication or passkeys (D12).
-   [X] Consider a composite foreign key `(category_id, user_id)` so the
    database also enforces that a secret's category has the same owner.
-   [X] Fix the issues found in the review.

**Step 3 — Automated checks**

-   [X] Add or improve architecture tests where useful (e.g. Policy and
    Form Request naming).
-   [X] Run the full Pest test suite, Pint, Larastan / PHPStan, and tsc.

**Step 4 — Dependencies**

-   [X] Review dependency vulnerabilities (`composer audit`,
    `npm audit`) and define an update strategy.

**Step 5 — Logging and error handling**

-   [X] Add application logging and error-handling conventions (what is
    never logged; error pages for 403, 404, 500).

**Step 6 — Documentation**

-   [X] Write the security and quality checklist and the known
    limitations.

### Deliverables

-   Security and quality checklist.
-   Documented known limitations.

### Exit criteria

Required checks pass and important security-sensitive workflows have
automated coverage.

------------------------------------------------------------------------

## Phase 8 --- Release and operations

**Goal:** Prepare the application for deployment and ongoing
maintenance.

### Tasks

-   [x] Create production Docker configuration (`docker/prod/`,
    `deploy/nas/`; plan: `docs/deployment-plan.md`).
-   [ ] Configure production environment variables and secrets.
-   [ ] Send mail through a queue, so the response time of the forgot
    password form does not reveal whether an email is registered (L1).
-   [x] Add the security headers to static files served by nginx
    (Laravel adds them only to its own responses).
-   [x] Configure asset build and deployment process
    (`deploy/nas/build.sh`).
-   [ ] Configure database backups.
-   [ ] Configure logging and monitoring.
-   [ ] Define migration and rollback procedures.
-   [ ] Document deployment and recovery steps.
-   [ ] Perform a release-readiness review.

### Deliverables

-   Reproducible production build.
-   Deployment documentation.
-   Backup and recovery procedure.

### Exit criteria

The application can be deployed and operated using documented
procedures.

------------------------------------------------------------------------

## Definition of Done

A feature is considered complete when:

-   [ ] Its expected behaviour is documented or otherwise clear.
-   [ ] It belongs to an identified module.
-   [ ] Validation and authorization are implemented where required.
-   [ ] Database changes are represented by migrations.
-   [ ] Relevant automated tests pass.
-   [ ] Pint and static analysis pass for the changed code.
-   [ ] The user interface handles loading, empty, success, and error
    states where relevant.
-   [ ] No secrets or environment-specific credentials are committed.
-   [ ] Any important architectural decision is documented.

## Immediate next steps

1.  Phase 7, Step 1: security review.
2.  Phase 7, Step 2: decide the open questions found in the review.

## Future options

Considered, not planned yet.

-   **User-specific encryption keys (envelope encryption).** Each user
    gets a random data key (DEK) that encrypts their secrets; the DEK is
    stored encrypted with a key derived from the login password
    (Argon2id, per-user salt). A stolen database and server configuration
    would then not be enough to read the secrets. Open questions:
    -   password reset: without the old password the DEK is lost; options
        are deleting the secrets, a recovery code shown once at
        registration, or both;
    -   where the DEK is kept during the session: the sessions are in the
        database, so the DEK would be encrypted with a per-session key
        kept only in an HttpOnly cookie;
    -   changes: Fortify login pipeline, registration, password change
        and reset, the `EncryptedWithSecretsKey` cast, tests.

## Notes

This roadmap is a living document. Update task status and scope as the
legacy analysis reveals the actual requirements. Do not treat a planned
feature as confirmed until its purpose and behaviour have been verified.
