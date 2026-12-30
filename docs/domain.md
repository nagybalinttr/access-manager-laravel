# Domain and module decisions

Outcome of Phase 0 (legacy discovery). The legacy feature inventory is in
[legacy-feature-list.md](legacy-feature-list.md).

## Purpose

Access Manager is a web application where each user stores and organises
their own secrets (credentials such as usernames and passwords).

The rewrite is **not** a one-to-one copy of the legacy application. The
legacy code is used to identify the required capabilities; behaviour and
data model are redesigned where the legacy solution is insecure or
unnecessarily complex.

## Glossary

| Term     | Meaning                                                           |
|----------|-------------------------------------------------------------------|
| User     | A registered person. Owns categories and secrets.                 |
| Category | A user-defined group for organising secrets (e.g. "Email", "FTP"). |
| Secret   | A stored credential: title, username, password, and notes.        |

## Modules

| Module         | Responsibility                                                                   | Legacy source                                   |
|----------------|----------------------------------------------------------------------------------|-------------------------------------------------|
| **Identity**   | Registration, login, logout, inactivity logout, profile editing, password change, security events | `login`, `logout`, `registration`, `profile`    |
| **Categories** | The user's categories: create, edit, delete, list, search                        | `categories`, `search`                          |
| **Secrets**    | The user's secrets: create, edit, delete, list, search, encrypted storage, generator | `password`, `assets/js/passwordgenerator.js`    |
| **LegacyImport** | One-off import of the legacy data (`php artisan legacy:import`, D21); no routes | `install/sample.sql`, `helpers/crypt.php`, `models/password.php` |

Dependency direction: **Secrets → Categories → Identity**. A module may
depend only on modules to its right. **LegacyImport** uses all three
(it writes users, categories, and secrets); no module depends on it, so
it can be removed after the import.

Not planned as separate modules:

-   **User Management** – the legacy application has no administrative
    user management; profile editing belongs to Identity.
-   **Search** – search is a feature of the module that owns the data
    (Categories, Secrets), not a module of its own.

## Decisions

| #  | Decision                                                                                     | Reason                                                                                              |
|----|----------------------------------------------------------------------------------------------|-----------------------------------------------------------------------------------------------------|
| D1 | A secret's category is **optional** (`category_id` nullable, `ON DELETE SET NULL`).          | Deleting a category must not delete the secrets in it.                                              |
| D2 | A secret has its own `user_id`.                                                              | Ownership checks do not depend on the category; the legacy app derived the owner via the category. |
| D3 | Secrets have **fixed fields**: `title`, `username`, `password`, `notes`. No `url` field.        | Simpler validation, search, and UI than the legacy free-form field list. A URL, if needed, goes into the notes. Revisit if needed. |
| D4 | Profile editing and password change belong to **Identity**.                                   | Closely tied to authentication; no admin user management exists.                                    |
| D5 | Sensitive secret fields are encrypted at rest (AES-256-CBC with a MAC) with a **separate key, `SECRETS_KEY`**, not with `APP_KEY`. A key change: the old key goes to `SECRETS_PREVIOUS_KEYS`, then `php artisan secrets:reencrypt` moves every secret to the new key, and `SECRETS_PREVIOUS_KEYS` is emptied again (steps in the README, "Changing the secrets key"). | Replaces the legacy hard-coded key and the removed `mcrypt` extension. A separate key can be changed without touching sessions and cookies (`APP_KEY`), and the other way round. The legacy app used one key for every user too; user-specific keys (envelope encryption) were considered and postponed (see ROADMAP). |
| D6 | User passwords are hashed with Laravel's hasher (bcrypt). A password has **at least 8 characters** and **at most 72 bytes**; there are no character-class rules. | The legacy `hash_hmac('sha512', password, username)` is a fast hash and unsuitable for passwords. Length matters more than character classes (NIST SP 800-63B). The minimum was 12 after the Phase 7 review (M3) and was set back to 8, the legacy minimum, at the owner's request (2026-12-21); NIST recommends 15 for a password used without a second factor, which this app does not have (D12, see security.md). Bcrypt ignores everything after 72 bytes, so longer passwords are rejected instead of silently shortened. |
| D7 | Users are logged out after **15 minutes of inactivity**: `SESSION_LIFETIME=15` (sliding), no "Remember me" (a manually sent `remember` field is removed by the `IgnoreRememberMe` middleware). An expired form token (HTTP 419) redirects to the login page. The header shows the **time left** (as the legacy header did), restarted after every response; **2 minutes** before expiry a dialog offers "Stay logged in" (one request extends the session); at expiry the encrypted page history is cleared and the page reloads to the login page. | Required by the legacy feature list (legacy session lifetime was 7200 s). A remember cookie would bypass the timeout. |
| D8 | The secret generator runs in the browser using `crypto.getRandomValues()`. It generates **18 characters** from a fixed 85-character set (letters, digits, `!@#$%^&*()-_=+[]{};:,.?`), about 115 bits, with rejection sampling so every character is equally likely. | The legacy generator used `Math.random()`, which is not cryptographically secure. A fixed length keeps the UI simple; the password field can still be edited. |
| D9 | ~~Legacy data is not migrated.~~ **Replaced by D21** (2026-12-21).                             | First considered not required, because legacy data is encrypted with `mcrypt`, which no longer exists in supported PHP. The format turned out to be readable with OpenSSL (D21). |
| D10 | Authentication uses **Laravel Fortify** (headless) with our own Inertia pages.                | Laravel-maintained auth backend; the React starter kit uses it too. No custom password handling.    |
| D11 | Password reset by email is supported; in development mail goes to the log (`MAIL_MAILER=log`). The forgot password form answers the same for every email: "If an account exists for that email, we have sent a password reset link." | Users must not be locked out; reset does not lose secrets because they are encrypted with `SECRETS_KEY`, not with the password (D5). |
| D12 | No two-factor authentication or passkeys for now.                                              | Not in the legacy app; considered in Phase 7 and postponed.                                          |
| D13 | Tests run against **PostgreSQL** (`access_manager_test`), not in-memory SQLite.                | Constraints and queries behave as in production: e.g. `LIKE` is case-sensitive in PostgreSQL but not in SQLite. |
| D14 | Category search is a **case-insensitive substring** match on the name, within the user's own categories; `%` and `_` match literally. | Matches what users expect from a search box; part of the list (`?search=`), not a separate page.   |
| D15 | A secret's decrypted **password and notes reach the browser only on explicit request, never in list page props**: on that secret's own pages (`/secrets/{id}`, `/secrets/{id}/edit`), and on the categories page when the user opens a category (as in the legacy app). That category's secrets come with a **separate JSON request** (`GET /categories/{id}/secrets`, `/secret-groups/without-category`), **one category at a time**, and are dropped when it closes. The secrets list shows title, username, and category. | Inertia props are visible in the page source and stored in the browser history; a list page would otherwise expose every password at once. A JSON response is not a page: it never enters the history and lives only in the open component's state. Every such response is sent with `Cache-Control: no-store`; secret pages are also encrypted in the browser history, which is cleared on logout, on the login page and at session expiry (D7). |
| D16 | The secrets list supports title search (as D14) and a category filter: all, one category, or **without category** (`?category=none`). | Only `title` is stored in plain text, so only the title can be searched. Secrets without a category (D1) must stay findable. |
| D17 | A password change or reset **logs out the user's other sessions**; the session that changed the password stays logged in. | Changing the password must lock out anyone who has taken over a session. Laravel's `AuthenticateSession` middleware compares the password hash stored in each session. |
| D18 | Login, registration, forgot password, reset password, and password change allow **5 attempts per minute** (login: per email and IP; password change: per user; the others: per IP). The sixth attempt gets a validation error on the form, not an error page. | Slows down password guessing and form abuse. Fortify limits only login by default; the other forms use the `identity-forms` limiter in `IdentityServiceProvider`. |
| D19 | **Security events** are stored in the `security_events` table: login, failed login, login blocked by the rate limit (`lockout`), logout, registration, password change, password reset — with the user, IP address, user agent, and time. A failed login with an unknown email is stored with `user_id = NULL`. Never stored: passwords, tokens, session ids, the typed email. Events are kept for **90 days**, pruned daily by the `scheduler` container. They are not shown to users yet. | A database table can be queried ("the last logins of a user", "failed logins per IP"), tested like other data, and shown to the user later. The typed email is not stored because users sometimes type their password into the email field. |
| D20 | With `APP_DEBUG=false`, errors 403, 404, 500, and 503 are shown as an **Inertia page** (`Error`) in the application layout, without technical details. With `APP_DEBUG=true` Laravel's detailed error page is kept. | Laravel's HTML error pages open in a modal during Inertia navigation and do not fit the application; the detailed page is needed for debugging. |
| D21 | Legacy data is **imported once** with `php artisan legacy:import` (`--dry-run` for the report only). The legacy dump is loaded into a temporary MariaDB container (`legacy-db`, Compose profile `legacy`, data in memory); the dump (`legacy/`, gitignored) and `LEGACY_SECRET_KEY` never enter the repository. The import writes only into an **empty database, in one transaction**. **Users:** name from first and last name, else the username; email in lowercase, a missing one is given with `--email=username:address`; a random password nobody knows. **Categories:** name; `slug` dropped. **Secrets:** owner and category from the legacy category; `password` = the first field of type "password", else the first field named like a password ("jelszó", "password", "pw", "PIN", …); `username` = the first field named like a user name (also "un"), else like an email address; the other fields (`Name: value` lines) and the comment → `notes`. A secret without any password field is imported with an empty password, everything in the notes, and a warning. Nothing is cut. Categories and secrets without an existing owner are left out with a warning; every other problem (missing email, value over the form limits, wrong key) is an error that stops the import. Reports name rows by legacy id, never by content. | The legacy data is needed after all. The legacy password hashes (HMAC-SHA512 keyed with the username) cannot be turned into bcrypt and are too weak to keep, so users set a new password with "Forgot your password?" (D11); their secrets are not affected (D5). The legacy encryption is AES-256-CBC with zero padding and no MAC (mcrypt `RIJNDAEL_128`, 32-byte key), which OpenSSL can read; a wrong key is detected because the result is not valid JSON. Stopping on errors instead of guessing means nothing is lost silently; the dry run shows every problem first. The real data had passwords in plain text fields ("pw", "jelszó") and a few entries without any password (notes, keys, policy numbers), hence the name-based fallback and the empty password. Tests use generated legacy data only. |
| D22 | Users and their data are deleted **from the console only**: `php artisan users:delete {email}` shows the user and how many categories, secrets, security events, sessions, and password reset tokens will be deleted, asks for confirmation (`--force` skips it; without interaction nothing is deleted), and deletes them in one transaction. `php artisan users:prune-orphans [--dry-run]` deletes records whose user no longer exists: categories and secrets (normally impossible, the foreign keys cascade), sessions and password reset tokens (no foreign key). Security events with `user_id = NULL` are not orphans (D19). | There is no administrator UI and users cannot delete their account yet. Categories, secrets, and security events are deleted by `ON DELETE CASCADE`; Laravel's `sessions` and `password_reset_tokens` tables have no foreign key, so they are deleted explicitly. The commands live in the application shell, so they can use every module without loosening the module boundaries. |
| D23 | Lists are in **Hungarian alphabetical order** by title or name: the secrets list, the categories list, the secrets of an opened category, and the category select boxes. The order uses the ICU collation `hu-x-icu` (`App\Shared\Database\AlphabeticalOrder`): small and capital letters and accented letters sort together (`ábra, Alfa, béta`), and `cs`, `gy`, `sz`, … are letters of their own (`cukor` before `csiga`). The id is the second sort column. | The database's default collation (`en_US.utf8`) sorts by byte value on the alpine PostgreSQL image (musl has no locale collation): every capital letter came before every small letter, and accented first letters at the end of the list. ICU is part of the image, in development and in production. |
| D24 | Users choose the **items per page** on the profile ("Preferences"): **10, 25, 50, or 100**, default 10, stored in `users.per_page`. It applies to the secrets and categories lists. | The legacy app had a fixed page size; long lists needed many pages. A fixed set of values keeps validation and the UI simple. |
| D25 | Secrets (on the secrets list) and categories (on the categories page) can be **deleted together**: "Select multiple" shows a checkbox on each row of the current page, "Select all on this page" selects every row, and "Delete selected" deletes them after a confirmation (`DELETE /secrets`, `DELETE /categories` with `ids[]`, at most 100). The delete is **all or nothing**: if any id is not one of the user's (another user's, or one that no longer exists), the answer is 403 and nothing is deleted. Afterwards the list opens on its first page with the same filters. Deleted categories keep their secrets without a category (D1). The secrets of an opened category are deleted one by one. | Cleaning up many entries one by one is slow. The selection is limited to one page so the user sees everything that will be deleted. One transaction and a count check keep the ownership rule of the single delete (403 for another user's item) without loading the rows. |
| D26 | After login, the application name in the header links to the **categories page** (`/categories`, also Fortify's `home`); for guests it links to `/`. | The categories page is the start page of the logged-in app, as in the legacy app. |

## Data model

### `categories`

| Column       | Type                    | Rules                          | Comment                                    |
|--------------|-------------------------|--------------------------------|--------------------------------------------|
| `id`         | bigint, PK              | auto increment                 |                                            |
| `user_id`    | bigint, FK → `users.id` | not null, `ON DELETE CASCADE`  | The owner; deleted together with the user. |
| `name`       | varchar(150)            | not null                       | Length inherited from the legacy app.      |
| `created_at` | timestamp               | nullable                       | Set by Eloquent.                           |
| `updated_at` | timestamp               | nullable                       | Set by Eloquent.                           |

Constraints:

-   `UNIQUE (user_id, name)` — a user cannot have two categories with the
    same name; different users can. Case-sensitive ("Email" ≠ "email").
    The index also serves queries filtered by `user_id`.

Changes from the legacy schema: `uid` → `user_id` (Laravel convention),
`slug` removed (routes use the id), foreign key and unique constraint
added.

### `security_events`

| Column       | Type                    | Rules                                   | Comment                                              |
|--------------|-------------------------|-----------------------------------------|------------------------------------------------------|
| `id`         | bigint, PK              | auto increment                          |                                                      |
| `user_id`    | bigint, FK → `users.id` | nullable, `ON DELETE CASCADE`           | `NULL` for failed logins with an unknown email (D19). |
| `type`       | varchar(32)             | not null                                | `SecurityEventType` enum: `login`, `login_failed`, `lockout`, `logout`, `registered`, `password_changed`, `password_reset`. |
| `ip_address` | varchar(45)             | nullable                                | IPv4 or IPv6.                                        |
| `user_agent` | varchar(512)            | nullable                                | Cut to 512 characters.                               |
| `created_at` | timestamp               | not null, default `now()`               | No `updated_at`: events are never changed.           |

Indexes: `(user_id, created_at)` for the events of one user;
`(created_at)` for pruning events older than 90 days.

### `secrets`

| Column        | Type                         | Rules                           | Encrypted | Comment                                          |
|---------------|------------------------------|---------------------------------|-----------|--------------------------------------------------|
| `id`          | bigint, PK                   | auto increment                  |           |                                                  |
| `user_id`     | bigint, FK → `users.id`      | not null, `ON DELETE CASCADE`   |           | The owner (D2); deleted together with the user.  |
| `category_id` | bigint, FK with `user_id` → `categories (id, user_id)` | nullable, `ON DELETE SET NULL (category_id)` |           | Optional (D1); set to null when the category is deleted. Must be a category of the same user. |
| `title`       | varchar(255)                 | not null                        | no        | Shown in lists; used for sorting and search. Max 255. |
| `username`    | text                         | nullable                        | yes       | Max 255 (validated).                             |
| `password`    | text                         | not null                        | yes       | Max 255 (validated).                             |
| `notes`       | text                         | nullable                        | yes       | Max 5000 (validated).                            |
| `created_at`  | timestamp                    | nullable                        |           | Set by Eloquent.                                 |
| `updated_at`  | timestamp                    | nullable                        |           | Set by Eloquent.                                 |

Constraints and indexes:

-   Index `(user_id, title)` — lists are always filtered by owner and
    sorted by title. Index `(category_id)` — category filter and
    `ON DELETE SET NULL`. PostgreSQL does not index foreign keys
    automatically.
-   No unique constraint on the title: two "Gmail" secrets for two
    accounts are normal.
-   The category must belong to the same user. The composite foreign
    key `(category_id, user_id) → categories (id, user_id)` enforces it in
    the database; it needs `UNIQUE (id, user_id)` on `categories`. On
    category deletion it uses `ON DELETE SET NULL (category_id)`
    (PostgreSQL 15+), which clears only the category and keeps the owner.
    A secret without a category is not checked (`MATCH SIMPLE`).
    Validation (`Rule::exists(...)->where('user_id', ...)`) gives the user
    a message before the database would reject the row.

Encrypted columns use `text`: the `encrypted` cast stores a base64 JSON
payload (IV, value, MAC) that is much longer than the original value.
Length limits are validated on the plain value. Encrypted columns cannot
be searched or sorted in SQL — only `title` can.

Changes from the legacy schema: table `passwords` → `secrets`, `cid` →
optional `category_id`, own `user_id` (D2), free-form `fields`/`value`
replaced by fixed columns (D3), `comment` → `notes`.

## Legacy reference

-   Repository: `access-manager-szakdolgozat`, `master` branch (custom PHP
    MVC, MySQL).
-   Schema: `install/sample.sql` – tables `users`, `categories` (`uid`,
    `name`, `slug`), `passwords` (`cid`, `title`, encrypted `fields` and
    `value`, `comment`).
-   Secret encryption: `application/helpers/crypt.php` (`mcrypt`
    `RIJNDAEL_128` in CBC mode with a 32-byte hard-coded key, which is
    AES-256-CBC; zero padding, no MAC; stored as base64(iv . ciphertext)).
-   Secret fields: `application/models/password.php` – `fields` is the
    JSON list of field names, `value` the JSON list of `{type, value}` in
    reverse order; every text passed through `htmlentities()`.
-   The legacy database ran on MariaDB 10.11 (`utf8mb3` tables) at the
    time of the import.
