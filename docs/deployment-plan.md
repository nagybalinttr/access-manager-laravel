# Deployment plan: Synology NAS

Plan (2026-12-21) for running the app on the Synology NAS, replacing
the legacy access site of the `nasWebServer` stack. Steps are ticked as
they are done.

## Target

A separate Docker Compose project on the NAS, independent of
`nasWebServer`:

| Service     | Contents                                         |
|-------------|--------------------------------------------------|
| `web`       | nginx with the built `public/` assets            |
| `app`       | PHP 8.3-FPM with the code baked in               |
| `scheduler` | same image, `php artisan schedule:work`          |
| `queue`     | same image, `php artisan queue:work`             |
| `database`  | PostgreSQL 17                                    |

-   No source code on the NAS: only `.env`, the database data, and
    backups, in `/volume1/docker/access-manager/`.
-   Only `127.0.0.1:8090` is published; the Synology reverse proxy
    terminates HTTPS in front of it.
-   Everything lives in this repository: the production Dockerfile and
    nginx config in `docker/prod/`, the NAS compose file, `.env.example`
    and scripts in `deploy/nas/`.

**Why separate, not in `nasWebServer`:** Laravel 13 needs PHP 8.3 (the
shared container is 8.2), the app uses PostgreSQL (the stack has only
MariaDB) and needs a scheduler and a queue worker; and a password
manager's `.env` (`SECRETS_KEY`) must not share a PHP-FPM process with
other sites.

**Who does what:** Claude writes the code and scripts, builds and
uploads the images, and tests (locally and through an SSH tunnel). The
owner runs every `sudo` command on the NAS, configures DSM (reverse
proxy, certificate, Task Scheduler, Hyper Backup), the router/DNS/VPN,
creates the SMTP account and enters its password.

## 0. Preparation

-   [x] Finish the open work: browser check of the categories page;
    delete the `temp-e2e@example.test` user.
-   [ ] Commit the current changes.
-   [ ] **Decide: public, or reachable only over VPN** (Tailscale or
    Synology VPN). If public, review the "Known limitations" of
    `security.md` first (8-character passwords, no 2FA, rate limits).
-   [ ] **Choose an SMTP relay** (port 25 is usually blocked from the
    NAS). Without it "Forgot your password?" does not work, and the
    imported users need it to set their passwords.

## 1. Production image (ROADMAP Phase 8)

-   [ ] `docker/prod/Dockerfile`, multi-stage:
    -   assets: `node:22`, `npm ci && npm run build`;
    -   vendor: `composer install --no-dev --optimize-autoloader`;
    -   app: `php:8.3-fpm` + `pdo_pgsql`, opcache, production `php.ini`,
        non-root user, only the runtime files;
    -   web: `nginx:alpine` + `public/` + nginx config.

    Two images, `access-manager-app` and `access-manager-web`, with a
    version tag (e.g. `1.0.0`).
-   [ ] Laravel production settings: trusted proxies
    (`bootstrap/app.php`), logs to stderr, `SESSION_SECURE_COOKIE=true`,
    `APP_DEBUG=false`.
-   [ ] Start-up: `php artisan migrate --force`, then `config:cache`,
    `route:cache`, `view:cache`.
-   [ ] `deploy/nas/compose.yaml`: the five services, Postgres data in
    `/volume1/docker/access-manager/data/postgres`, health checks,
    `restart: unless-stopped`, port `127.0.0.1:8090:80` only; with
    `.env.example` and a README.
-   [ ] Local test on the Mac: production images, a copy of the dev DB,
    `APP_ENV=production`; login, timer, categories, secrets, password
    reset email (Mailpit).

## 2. NAS preparation (owner runs the sudo commands)

-   [ ] Check the Compose version: `sudo docker compose version`.
-   [ ] Create `/volume1/docker/access-manager/{data/postgres,backups}`.
-   [ ] NAS `.env` (`chmod 600`):
    -   a **new** `APP_KEY` and a strong DB password;
    -   **the same `SECRETS_KEY` as the dev `.env`** (the secrets are
        encrypted with it), copied file to file with `scp`, never shown
        in chat or committed;
    -   `APP_URL=https://…`, SMTP settings.
-   [ ] Store `SECRETS_KEY` and the `.env` in a password manager:
    without the key a database backup is useless.

## 3. First deployment

-   [ ] On the Mac: `docker buildx build --platform linux/amd64`,
    `docker save`, `scp` to the NAS; on the NAS `sudo docker load`.
-   [ ] Data:
    1.  stop changing data in the dev app;
    2.  a fresh `pg_dump` of the dev DB (the one in `backups/` is out of
        date);
    3.  `scp` it to the NAS;
    4.  `sudo docker compose up -d database`, restore the dump;
    5.  check: counts of users, categories and secrets; decrypt one
        secret.
-   [ ] `sudo docker compose up -d` (`migrate --force` should find
    nothing to do).
-   [ ] Test before the reverse proxy, through an SSH tunnel:
    `ssh -L 8090:127.0.0.1:8090 nas`, then `http://localhost:8090`
    (browsers treat localhost as secure, so secure cookies work).

## 4. Making it reachable

-   [ ] Synology reverse proxy: a **temporary host name** (e.g.
    `vault.<domain>`, or a VPN-only name) → `localhost:8090`,
    with `X-Forwarded-Proto: https`; Let's Encrypt certificate.
-   [ ] Test over HTTPS: login, logout, timer; categories, create, edit
    and delete a secret; **the password reset email arrives**; headers
    (`no-store`, secure cookie).
-   [ ] Existing users set their passwords with "Forgot your password?";
    then tick the last item of ROADMAP Phase 6.

## 5. Switch-over and legacy removal

-   [ ] Reverse proxy: `<app-host>` → `8090`; remove the
    temporary host name.
-   [ ] Stop the legacy access site, after a **final backup** of the
    MariaDB `access` database, kept in a safe place.
-   [ ] After 1–2 weeks, remove the access site from `nasWebServer`
    (nginx config, `sites/access`, and the database service if nothing
    else needs it). Needs the owner's explicit approval.

## 6. Operations

-   [ ] Backups: a daily `pg_dump` script in the Synology Task Scheduler
    (root), 30 days kept, in `backups/`; Hyper Backup of that folder; a
    restore test once a month.
-   [ ] Updates: new image tag → `load` → `pg_dump` before migrating →
    `up -d`. Rollback: the previous tag and the dump.
-   [ ] Dev environment: after going live the real data is also in the
    dev DB. Empty it (`migrate:fresh`) and give dev a **new**
    `SECRETS_KEY`; keep `backups/`.
-   [ ] Documentation: README "Deploying to the NAS", ROADMAP Phase 8,
    `security.md` (proxy, HTTPS, backups).

## Main risks

-   A wrong `SECRETS_KEY`: the secrets cannot be decrypted. The check in
    step 3 catches it.
-   No SMTP: users cannot set their passwords.
-   No trusted proxies: wrong https URLs and cookies.
