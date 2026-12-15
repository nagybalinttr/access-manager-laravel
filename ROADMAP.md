# Development Roadmap

Implementation plan for the modern Access Manager rewrite.

> **Current status:** Planning\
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

-   [ ] Review the legacy repository structure and application entry
    points.
-   [ ] Run the legacy application locally if practical.
-   [ ] Inventory existing screens and user workflows.
-   [ ] Inspect the legacy SQL dump (`adatok.sql`) and identify tables,
    keys, indexes, and relationships.
-   [ ] Identify MySQL-specific SQL, data types, and behaviours.
-   [ ] Document authentication and password-management behaviour.
-   [ ] Document user/profile and category behaviour.
-   [ ] Identify search behaviour and filtering rules.
-   [ ] Identify roles, permissions, protected resources, or other
    access-control concepts, if present.
-   [ ] Separate required functionality from obsolete or unused
    functionality.
-   [ ] Create an initial domain glossary and feature list.

### Deliverables

-   Legacy feature inventory.
-   Legacy database/schema notes.
-   Confirmed business requirements.
-   Initial module boundaries.
-   List of data migration requirements, if any.

### Exit criteria

The core purpose of Access Manager and the functionality required in the
rewrite are understood. The proposed modules are supported by evidence
from the legacy application rather than assumptions.

------------------------------------------------------------------------

## Phase 1 --- Project foundation

**Goal:** Create a reproducible Laravel development environment.

### Tasks

-   [ ] Create the new repository or initialise the rewrite branch.
-   [ ] Create a Laravel 13 application using PHP 8.3 or newer.
-   [ ] Add Docker Compose configuration.
-   [ ] Create the PHP-FPM image and Dockerfile.
-   [ ] Configure Nginx.
-   [ ] Add PostgreSQL and a persistent database volume.
-   [ ] Configure environment variables and an `.env.example`.
-   [ ] Verify Laravel can connect to PostgreSQL.
-   [ ] Install and configure Inertia.js, React, and TypeScript.
-   [ ] Configure Vite and Tailwind CSS.
-   [ ] Add a basic application layout and health-check route.
-   [ ] Add Laravel Pint.
-   [ ] Add Pest and verify a test can run.
-   [ ] Add Larastan / PHPStan with an initial practical baseline.
-   [ ] Document setup and common Docker commands in the README.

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

-   [ ] Create the initial `app/Modules` structure.
-   [ ] Decide how module route files are registered.
-   [ ] Define module naming and folder conventions.
-   [ ] Define rules for module-to-module dependencies.
-   [ ] Decide how shared code is reviewed and placed in `app/Shared`.
-   [ ] Add an example module with one route, controller, Action, and
    test.
-   [ ] Add architecture tests or dependency checks where useful.
-   [ ] Document the conventions.

### Deliverables

-   Working module registration.
-   Written module-boundary rules.
-   One example feature implemented using the agreed conventions.

### Exit criteria

A new feature can be added to a module consistently, and module
dependencies are understandable.

------------------------------------------------------------------------

## Phase 3 --- Identity and authentication

**Goal:** Implement secure authentication using Laravel-supported
components.

### Tasks

-   [ ] Confirm authentication requirements from the legacy application.
-   [ ] Select and install the appropriate Laravel authentication
    starter.
-   [ ] Implement registration, if required.
-   [ ] Implement login and logout.
-   [ ] Implement password reset.
-   [ ] Implement email verification if required.
-   [ ] Configure session and password security.
-   [ ] Add authentication feature tests.
-   [ ] Verify guest and authenticated route behaviour.

### Deliverables

-   Working authentication flows.
-   React/Inertia authentication pages.
-   Automated tests for the main authentication scenarios.

### Exit criteria

Authentication works end-to-end and is covered by tests. No custom
password cryptography or unnecessary replacement of Laravel security
mechanisms is introduced.

------------------------------------------------------------------------

## Phase 4 --- User management

**Goal:** Rebuild user and profile functionality.

### Tasks

-   [ ] Confirm user fields and profile behaviour from the legacy
    system.
-   [ ] Design the PostgreSQL user-related schema.
-   [ ] Create migrations, models, factories, and seeders.
-   [ ] Implement user listing and detail views where required.
-   [ ] Implement profile viewing and editing.
-   [ ] Implement administrative user creation and updates if required.
-   [ ] Add Form Request validation.
-   [ ] Add authorization Policies.
-   [ ] Add feature tests for access restrictions and validation.
-   [ ] Add pagination and filtering where needed.

### Deliverables

-   User/profile workflows.
-   Database constraints and indexes.
-   Tests for user-management permissions.

### Exit criteria

Users can perform only the actions allowed by the confirmed business
rules.

------------------------------------------------------------------------

## Phase 5 --- Categories

**Goal:** Rebuild category-related functionality.

### Tasks

-   [ ] Confirm category behaviour and relationships in the legacy
    application.
-   [ ] Design the category schema.
-   [ ] Implement migrations, models, factories, and seeders.
-   [ ] Implement category listing and required CRUD operations.
-   [ ] Add validation and authorization.
-   [ ] Add tests for category rules and relationships.
-   [ ] Implement the corresponding Inertia pages.

### Deliverables

-   Category workflows.
-   Tested database relationships and business rules.

### Exit criteria

Category behaviour matches the confirmed requirements, including
validation and access rules.

------------------------------------------------------------------------

## Phase 6 --- Search

**Goal:** Rebuild the legacy search capabilities with predictable
behaviour.

### Tasks

-   [ ] Document searchable fields and expected matching behaviour.
-   [ ] Define filters, sorting, and pagination.
-   [ ] Implement query logic in the owning module.
-   [ ] Add appropriate PostgreSQL indexes based on actual queries.
-   [ ] Evaluate PostgreSQL full-text search only if the requirements
    justify it.
-   [ ] Add tests for search results, filters, sorting, and
    authorization.
-   [ ] Implement the Inertia search interface.

### Deliverables

-   Search and filtering workflows.
-   Relevant indexes.
-   Automated search tests.

### Exit criteria

Search results are correct, access-controlled, and performant for the
expected data volume.

------------------------------------------------------------------------

## Phase 7 --- Data migration (if required)

**Goal:** Move legacy data safely into PostgreSQL, if existing data must
be retained.

### Tasks

-   [ ] Confirm whether production or historical legacy data must be
    migrated.
-   [ ] Map legacy tables and columns to the new schema.
-   [ ] Define transformations for incompatible MySQL data types.
-   [ ] Plan ID and relationship preservation.
-   [ ] Build a repeatable import process.
-   [ ] Validate record counts and relationships.
-   [ ] Test invalid, incomplete, and duplicate records.
-   [ ] Document backup, rollback, and cutover procedures.

### Deliverables

-   Repeatable migration/import procedure.
-   Data validation report.
-   Cutover and rollback plan, if applicable.

### Exit criteria

Migrated data is verified and the import can be repeated safely. If no
legacy data needs to be retained, document that this phase is not
required.

------------------------------------------------------------------------

## Phase 8 --- Security and quality hardening

**Goal:** Improve confidence in the application before release.

### Tasks

-   [ ] Review authentication and authorization paths.
-   [ ] Check mass-assignment protection and input validation.
-   [ ] Review file upload handling if applicable.
-   [ ] Review CSRF, session, and cookie settings.
-   [ ] Review database constraints and transaction boundaries.
-   [ ] Run the full Pest test suite.
-   [ ] Run Pint and Larastan / PHPStan.
-   [ ] Add or improve architecture tests where useful.
-   [ ] Configure GitHub Actions for tests and static checks.
-   [ ] Review dependency vulnerabilities and update strategy.
-   [ ] Add application logging and error-handling conventions.

### Deliverables

-   Automated CI pipeline.
-   Security and quality checklist.
-   Documented known limitations.

### Exit criteria

Required checks pass and important security-sensitive workflows have
automated coverage.

------------------------------------------------------------------------

## Phase 9 --- Release and operations

**Goal:** Prepare the application for deployment and ongoing
maintenance.

### Tasks

-   [ ] Create production Docker configuration.
-   [ ] Configure production environment variables and secrets.
-   [ ] Configure asset build and deployment process.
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

1.  Complete Phase 0 by inspecting the legacy repository and SQL schema.
2.  Confirm the application's actual access-management domain and
    required workflows.
3.  Finalise module boundaries and the initial database model.
4.  Start Phase 1 and build the Docker/Laravel/PostgreSQL/Inertia
    foundation.

## Notes

This roadmap is a living document. Update task status and scope as the
legacy analysis reveals the actual requirements. Do not treat a planned
feature as confirmed until its purpose and behaviour have been verified.
