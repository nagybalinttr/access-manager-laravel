# Security review

Outcome of the Phase 7 security review. Decisions referenced as D1, D2, …
are in [domain.md](domain.md). This document becomes the security and
quality checklist at the end of Phase 7.

## Findings

Severity: **High** — undermines a security requirement; **Medium** —
weakens protection; **Low** — documented, revisited later.

| #  | Severity | Finding                                                                                                   | Status  |
|----|----------|-----------------------------------------------------------------------------------------------------------|---------|
| H1 | High     | A manually sent `remember` field created a long-lived remember cookie, bypassing the 15-minute logout (D7). | Fixed: `IgnoreRememberMe` middleware on Fortify routes. |
| H2 | High     | Secret pages could stay in the browser: `Cache-Control` allowed storing them, and Inertia kept the props (including the password) unencrypted in the browser history. | Fixed: `no-store` and Inertia history encryption on secret pages; history cleared on logout and on the login page. |
| M1 | Medium   | After a password change or reset, other sessions of the user stayed logged in.                             | Fixed: `authenticateSessions()` adds `AuthenticateSession` to the `web` group; the session that changed the password stays logged in. |
| M2 | Medium   | Only login was rate limited; registration, password reset, and password change were not. The login limit answered with a 429 error page that Inertia cannot display. | Fixed: five attempts per minute on every Fortify form (D18); the sixth gets a validation error on the form. |
| M3 | Medium   | Weak password rule (8 characters minimum); bcrypt silently ignored everything after 72 bytes.             | Fixed: at least 12 characters and at most 72 bytes (D6). |
| M4 | Medium   | No security headers (`X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`).                     | Fixed: global `SetSecurityHeaders` middleware on every Laravel response. Static files served by nginx do not get them yet (Phase 8). |
| M5 | Medium   | That a secret's category belongs to the same user was enforced only by validation, not by the database.  | Fixed: composite foreign key `(category_id, user_id)` with `ON DELETE SET NULL (category_id)`. |

## Low-priority findings

Documented only; revisited later.

| #  | Finding | Note |
|----|---------|------|
| L1 | **User enumeration:** the password reset form and registration reveal whether an email is registered. | Partly fixed: the forgot password form gives the same answer for every email (`PasswordResetLinkResponse`). Registration and email change still reveal it ("The email has already been taken."); accepted, slowed down by the rate limit (D18). Revisit together with L6: hiding it requires email verification. Login does not reveal it (generic message, same response time). |
| L2 | **Version disclosure:** responses contain `Server: nginx/<version>` and `X-Powered-By: PHP/<version>`. | Production configuration (Phase 8). |
| L3 | **Production settings:** `APP_DEBUG=true` and no `SESSION_SECURE_COOKIE` in the development configuration. | Production configuration (Phase 8). |
| L4 | **`APP_KEY`:** losing it makes every secret unreadable; after a key change, `APP_PREVIOUS_KEYS` keeps old secrets readable, but there is no command to re-encrypt them; whoever has the server and the database can decrypt every secret (not zero-knowledge). | Known limitation; backups in Phase 8. |
| L5 | **Clipboard:** a copied password stays in the clipboard. | Optional: clear it after a timeout. |
| L6 | **No email verification:** anyone can register with someone else's email address, which then blocks the real owner from registering. | Open decision. |
| L7 | **Idle tab after session expiry:** if the session expires without any further request, the history key stays in `sessionStorage` until the tab is closed. Pressing Back in that tab can restore a secret page without contacting the server. | Optional: a client-side inactivity timer that calls `router.clearHistory()` after 15 minutes. |

## Dependencies

Audited on 2026-12-19 (Phase 7, Step 4). `composer audit` reported 26
advisories in `symfony/*` 7.4.26 and `guzzlehttp/guzzle` 8.7.0, published
on 2026-12-16; `npm audit` reported none. All packages were updated
within their version constraints (22 Composer packages, among them
Symfony 7.4.27, Laravel 13.48, Guzzle 8.8.1; Vite 8.4.4, TypeScript 7.1,
Inertia 3.12). Both audits are now clean. Update strategy: manual, see
the README ("Dependency updates").

## Logging and error handling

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

## Reviewed without findings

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
