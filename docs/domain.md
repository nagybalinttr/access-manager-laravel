# Domain and module decisions

Outcome of Phase 0 (legacy discovery). The legacy feature inventory is in
[legacy-feature-list.md](legacy-feature-list.md).

## Purpose

Access Manager is a web application where each user stores and organises
their own secrets (credentials such as usernames, passwords, and URLs).

The rewrite is **not** a one-to-one copy of the legacy application. The
legacy code is used to identify the required capabilities; behaviour and
data model are redesigned where the legacy solution is insecure or
unnecessarily complex.

## Glossary

| Term     | Meaning                                                           |
|----------|-------------------------------------------------------------------|
| User     | A registered person. Owns categories and secrets.                 |
| Category | A user-defined group for organising secrets (e.g. "Email", "FTP"). |
| Secret   | A stored credential: title, username, password, URL, and notes.   |

## Modules

| Module         | Responsibility                                                                   | Legacy source                                   |
|----------------|----------------------------------------------------------------------------------|-------------------------------------------------|
| **Identity**   | Registration, login, logout, inactivity logout, profile editing, password change | `login`, `logout`, `registration`, `profile`    |
| **Categories** | The user's categories: create, edit, delete, list, search                        | `categories`, `search`                          |
| **Secrets**    | The user's secrets: create, edit, delete, list, encrypted storage                | `password`, `assets/js/passwordgenerator.js`    |

Dependency direction: **Secrets → Categories → Identity**. A module may
depend only on modules to its right.

Not planned as separate modules:

-   **User Management** – the legacy application has no administrative
    user management; profile editing belongs to Identity.
-   **Search** – search is a feature of the module that owns the data
    (Categories, later Secrets), not a module of its own.

## Decisions

| #  | Decision                                                                                     | Reason                                                                                              |
|----|----------------------------------------------------------------------------------------------|-----------------------------------------------------------------------------------------------------|
| D1 | A secret's category is **optional** (`category_id` nullable, `ON DELETE SET NULL`).          | Deleting a category must not delete the secrets in it.                                              |
| D2 | A secret has its own `user_id`.                                                              | Ownership checks do not depend on the category; the legacy app derived the owner via the category. |
| D3 | Secrets have **fixed fields**: `title`, `username`, `password`, `url`, `notes`.               | Simpler validation, search, and UI than the legacy free-form field list. Revisit if needed.         |
| D4 | Profile editing and password change belong to **Identity**.                                   | Closely tied to authentication; no admin user management exists.                                    |
| D5 | Sensitive secret fields are encrypted at rest with Laravel's `encrypted` casts (`APP_KEY`).   | Replaces the legacy hard-coded key and the removed `mcrypt` extension.                              |
| D6 | User passwords are hashed with Laravel's hasher (bcrypt/argon2).                              | The legacy `hash_hmac('sha512', password, username)` is a fast hash and unsuitable for passwords.   |
| D7 | Users are logged out after **15 minutes of inactivity**.                                       | Required by the legacy feature list (legacy session lifetime was 7200 s).                           |
| D8 | The secret generator runs in the browser using `crypto.getRandomValues()`.                     | The legacy generator used `Math.random()`, which is not cryptographically secure.                   |
| D9 | Legacy data is **not migrated**.                                                              | Not required; legacy data is encrypted with `mcrypt`, which no longer exists in supported PHP.      |

## Legacy reference

-   Repository: `access-manager-szakdolgozat`, `master` branch (custom PHP
    MVC, MySQL).
-   Schema: `install/sample.sql` – tables `users`, `categories` (`uid`,
    `name`, `slug`), `passwords` (`cid`, `title`, encrypted `fields` and
    `value`, `comment`).
-   Secret encryption: `application/helpers/crypt.php` (`mcrypt`,
    hard-coded key).
