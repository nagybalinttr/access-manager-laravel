# Security and quality

The security requirements of the application with the tests that cover
them, the checklist for changes, the known limitations, and the outcome
of the Phase 7 security review. Decisions referenced as D1, D2, … are in
[domain.md](domain.md); code conventions in [modules.md](modules.md).

## Security requirements

Every requirement is enforced in code and covered by automated tests
(`tests/Feature/…` unless noted).

| Area | Requirement | Enforced by | Tests |
|------|-------------|-------------|-------|
| Authorization | A user sees and changes only their own categories and secrets. | Policies + `can` on routes; `whereBelongsTo` in lists; owner from `auth()` only | `Categories/*`, `Secrets/*` ("forbids … of another user", "lists only …", "ignores an owner sent in the request") |
| Ownership in the database | A secret's category belongs to the same user. | Scoped `Rule::exists`; composite foreign key (M5) | `Secrets/CreateSecretTest`, `UpdateSecretTest`, `SecretModelTest` |
| Mass assignment | `user_id` and `category_id` cannot be set from the request. | `#[Fillable]` | `Secrets/SecretModelTest`, `CreateSecretTest` |
| Encryption at rest | Username, password, and notes of a secret are encrypted with `SECRETS_KEY`, not `APP_KEY` (D5), and never serialized; the key can be changed (`secrets:reencrypt`). | `EncryptedWithSecretsKey` cast, `#[Hidden]` | `Secrets/SecretModelTest`, `SecretsKeyTest` |
| Secrets in the browser | Password and notes only on the secret's own pages, or one opened category at a time via a separate JSON request; never in list props (D15). Not cached; history encrypted and cleared on logout and session expiry. | Explicit props; JSON endpoints; `no-store`, `inertia.encrypt`; `LogoutResponse`, `SessionTimer` | `Secrets/ListSecretsTest`, `SecretBrowserStorageTest`, `CategorySecretsTest` |
| Passwords | At least 8 characters, at most 72 bytes; bcrypt (D6). | `Password::defaults()`, `PasswordValidationRules` | `Identity/PasswordRulesTest` |
| Sessions | Logout after 15 minutes of inactivity; no "Remember me" (D7). | `SESSION_LIFETIME`, `IgnoreRememberMe` | `Identity/InactivityLogoutTest`, `RememberMeTest` |
| Sessions | A password change or reset logs out the other sessions (D17). | `authenticateSessions()` | `Identity/OtherSessionsLogoutTest` |
| Brute force | 5 attempts per minute on the Fortify forms (D18). | Named rate limiters | `Identity/RateLimitTest` |
| Client IP behind proxies | The rate limits and the security event log see the client's IP behind Cloudflare and the Synology proxy; a client cannot set its own IP with `X-Forwarded-For`. | `trustProxies` (For and Proto only), `config/trustedproxy.php` | `TrustedProxiesTest` |
| Production image | No `.env`, tests or development packages in the image; runs as `www-data`; static files get the security headers. | `docker/prod/Dockerfile.dockerignore`, `security-headers.conf` | `deploy/nas/check-image.sh` |
| User enumeration | Login and forgot password answer the same for every email (L1). | Fortify message; `PasswordResetLinkResponse` | `Identity/LoginTest`, `PasswordResetTest` |
| Browser | Security headers on every Laravel response. | `SetSecurityHeaders` | `SecurityHeadersTest` |
| Errors | No technical details on error pages when debug is off (D20). | `bootstrap/app.php`, `Error` page | `ErrorPagesTest` |
| Logs | No argument values in stack traces. | `docker/php/app.ini` | `Unit/PhpConfigurationTest` |
| Audit | Security events recorded for 90 days, without credentials (D19). | `RecordSecurityEvents`, scheduler | `Identity/SecurityEventsTest` |
| Account deletion | Deleting a user removes all their data, including sessions and reset tokens; only after confirmation (D22). | `DeleteUser`, `users:delete`, `users:prune-orphans` | `Console/DeleteUserCommandTest`, `PruneOrphansCommandTest` |
| Legacy import | Decrypted legacy values are never printed; the import is all or nothing and only into an empty database; the dump and the legacy key stay out of the repository (D21). | Messages by legacy id, `#[SensitiveParameter]`, transaction, `/legacy/` in `.gitignore` | `LegacyImport/*` |
| Architecture | Module boundaries, naming, no debug functions, no weak hashing or random functions. | Pest architecture tests | `Unit/ArchitectureTest` |

## Checklist for changes

Before a commit, all checks must pass:

```bash
docker compose exec app php artisan test
docker compose exec app composer analyse
docker compose exec app ./vendor/bin/pint --test
docker compose exec node npm run typecheck
```

When a phase is finished, before a release, and about monthly:
`composer audit` and `npm audit` (README, "Dependency updates").

For a change that adds a route, a model, or a field:

-   [ ] A route with a record has `->can(...)` and a Policy; lists are
    scoped to the user; the owner comes from `auth()`, never from the
    request.
-   [ ] A test acts as a second user and gets 403 (or does not see the
    record in lists).
-   [ ] Input is validated in a Form Request; references to other
    records are scoped to the user (`Rule::exists(...)->where(...)`).
-   [ ] A foreign key that implies ownership is also enforced by the
    database.
-   [ ] Pages get explicit props, never a whole model; sensitive fields
    only where they are displayed (D15).
-   [ ] Sensitive columns are `encrypted` and `#[Hidden]`.
-   [ ] Nothing from the "never logged" list in
    [modules.md](modules.md) reaches the log.
-   [ ] Decisions are recorded in [domain.md](domain.md), conventions in
    [modules.md](modules.md).

## Known limitations

Accepted for now; the related findings are below. The app is public
since 2026-12-21 (`<app-host>`); the owner reviewed these
before it went public and accepted them as they are, in particular open
registration, the 8-character minimum and no second factor.

-   **Not zero-knowledge:** the server encrypts secrets with one key,
    `SECRETS_KEY`, for every user. Whoever has the server configuration
    and the database can read every secret; losing the key makes every
    secret unreadable (L4). User-specific keys (envelope encryption) are
    a possible future change (ROADMAP).
-   **No two-factor authentication or passkeys** (D12).
-   **Short passwords:** the minimum is 8 characters (D6). With no second
    factor, NIST SP 800-63B recommends at least 15; one password protects
    all of the user's secrets.
-   **No email verification:** an email address can be registered by
    someone else; registration reveals whether an email is registered
    (L1, L6).
-   **Browser:** a copied password stays in the clipboard (L5).
-   **Search:** only the title of a secret can be searched, because the
    other fields are encrypted (D16).
-   **Account:** users cannot delete their account (only from the
    console: `users:delete`, D22) or see their security events.
-   **Legacy import:** imported users must set a new password with
    "Forgot your password?" (D21). The legacy key is hard-coded in the
    legacy repository, so a legacy dump is as sensitive as plain text:
    delete it, and remove `LEGACY_SECRET_KEY`, after the import.
-   **Rate limits** are per IP for registration and password reset;
    users behind the same IP share the limit.
-   **Production (2026-12-21):** the production images and settings fix
    L2 and L3, mail goes through Brevo, the client IP is taken from the
    trusted proxies, static files get the security headers
    (`docs/deployment-plan.md`). Still open: automated backups and
    monitoring (Phase 8).
-   **No proxy in front:** the app is reached directly through the
    router and the Synology reverse proxy (port <public-port>, DNS only); there is
    no Cloudflare WAF or DDoS protection, only the app's own rate limits.
    The home IP is public in DNS.

## Phase 7 security review

### Findings

Severity: **High** — undermines a security requirement; **Medium** —
weakens protection; **Low** — documented, revisited later.

| #  | Severity | Finding                                                                                                   | Status  |
|----|----------|-----------------------------------------------------------------------------------------------------------|---------|
| H1 | High     | A manually sent `remember` field created a long-lived remember cookie, bypassing the 15-minute logout (D7). | Fixed: `IgnoreRememberMe` middleware on Fortify routes. |
| H2 | High     | Secret pages could stay in the browser: `Cache-Control` allowed storing them, and Inertia kept the props (including the password) unencrypted in the browser history. | Fixed: `no-store` and Inertia history encryption on secret pages; history cleared on logout and on the login page. |
| M1 | Medium   | After a password change or reset, other sessions of the user stayed logged in.                             | Fixed: `authenticateSessions()` adds `AuthenticateSession` to the `web` group; the session that changed the password stays logged in. |
| M2 | Medium   | Only login was rate limited; registration, password reset, and password change were not. The login limit answered with a 429 error page that Inertia cannot display. | Fixed: five attempts per minute on every Fortify form (D18); the sixth gets a validation error on the form. |
| M3 | Medium   | Weak password rule (8 characters minimum); bcrypt silently ignored everything after 72 bytes.             | Fixed: at most 72 bytes (D6). The minimum was raised to 12, then set back to 8 at the owner's request (2026-12-21); see Known limitations. |
| M4 | Medium   | No security headers (`X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`).                     | Fixed: global `SetSecurityHeaders` middleware on every Laravel response. Static files served by nginx do not get them yet (Phase 8). |
| M5 | Medium   | That a secret's category belongs to the same user was enforced only by validation, not by the database.  | Fixed: composite foreign key `(category_id, user_id)` with `ON DELETE SET NULL (category_id)`. |

### Low-priority findings

Documented only; revisited later.

| #  | Finding | Note |
|----|---------|------|
| L1 | **User enumeration:** the password reset form and registration reveal whether an email is registered. | Partly fixed: the forgot password form gives the same answer for every email (`PasswordResetLinkResponse`). Registration and email change still reveal it ("The email has already been taken."); accepted, slowed down by the rate limit (D18). Revisit together with L6: hiding it requires email verification. Login does not reveal it (generic message, same response time). |
| L2 | **Version disclosure:** responses contain `Server: nginx/<version>` and `X-Powered-By: PHP/<version>`. | Fixed in production: `server_tokens off`, `expose_php = Off`, `fastcgi_hide_header X-Powered-By` (`docker/prod/`). Development unchanged. |
| L3 | **Production settings:** `APP_DEBUG=true` and no `SESSION_SECURE_COOKIE` in the development configuration. | Fixed in production: `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true` (`deploy/nas/.env.example`). |
| L4 | **Encryption key:** losing it makes every secret unreadable; after a key change there was no command to re-encrypt the secrets; whoever has the server and the database can decrypt every secret (not zero-knowledge). | Partly fixed: secrets have their own key, `SECRETS_KEY`, separate from `APP_KEY`; `secrets:reencrypt` moves them to a new key (D5). One key for every user remains; backups in Phase 8. |
| L5 | **Clipboard:** a copied password stays in the clipboard. | Optional: clear it after a timeout. |
| L6 | **No email verification:** anyone can register with someone else's email address, which then blocks the real owner from registering. | Open decision. |
| L7 | **Idle tab after session expiry:** if the session expires without any further request, the history key stays in `sessionStorage` until the tab is closed. Pressing Back in that tab can restore a secret page without contacting the server. | Fixed: the header timer (D7) clears the history and reloads the page when the session expires (`SessionTimer`). |

### Dependencies

Audited on 2026-12-19 (Phase 7, Step 4). `composer audit` reported 26
advisories in `symfony/*` 7.4.26 and `guzzlehttp/guzzle` 8.7.0, published
on 2026-12-16; `npm audit` reported none. All packages were updated
within their version constraints (22 Composer packages, among them
Symfony 7.4.27, Laravel 13.48, Guzzle 8.8.1; Vite 8.4.4, TypeScript 7.1,
Inertia 3.12). Both audits are now clean. Update strategy: manual, see
the README ("Dependency updates").

### Logging and error handling

Reviewed in Phase 7, Step 5; rules in [modules.md](modules.md)
("Logging and errors").

-   **Stack traces** included argument values, so a failed save of a
    secret could write the beginning of its password into the log (for
    example with a missing `APP_KEY`). Fixed: `zend.exception_ignore_args`
    in the `app` image.
-   **Error pages:** 403, 404, 500, and 503 are shown as an Inertia page
    without technical details when `APP_DEBUG` is off (D20).
-   **Security events:** logins, failed logins, lockouts, logouts,
    registrations, password changes, and resets are stored for 90 days
    (D19), without credentials or typed email addresses.
-   **Development only:** `MAIL_MAILER=log` writes password reset links
    into `storage/logs/laravel.log`; whoever can read the log can reset
    any password. The IP address of security events is the Docker
    network gateway locally; behind a reverse proxy, `TrustProxies` would
    be needed. Neither matters as long as the application does not run
    in production.

### Reviewed without findings

-   **Authorization:** every route with a record uses `can`; lists are
    scoped to the user; the owner is never taken from the request.
    Covered by tests acting as a second user.
-   **Mass assignment:** `#[Fillable]` excludes `user_id` and
    `category_id`; Fortify actions write only validated fields.
-   **CSRF:** `web` middleware group, `XSRF-TOKEN` cookie,
    `SameSite=lax`; an expired token (419) redirects to the login page.
-   **Session fixation:** the session is regenerated on login and
    invalidated on logout.
-   **SQL injection:** queries use the query builder; `LIKE` patterns are
    escaped (`LikePattern`).
-   **XSS:** React escapes output; `dangerouslySetInnerHTML` is not used.
-   **Login:** generic error message, emails lowercased
    (`lowercase_usernames`).
-   **Storage:** user passwords hashed with bcrypt (12 rounds); secret
    fields encrypted with AES-256 and a MAC (D5); `APP_KEY` has never
    been committed.
-   **Transactions:** every Action performs a single write, so no
    transaction is needed; deletion behaviour is defined by foreign keys
    (`CASCADE`, `SET NULL`).
