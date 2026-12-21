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
-   [x] **Decide: public, or reachable only over VPN** (Tailscale or
    Synology VPN). Decided 2026-12-21: **public**.
-   [x] Because it is public: review the "Known limitations" of
    `security.md` first. Decided 2026-12-21: keep open registration,
    the 8-character minimum, and no 2FA (accepted in `security.md`).
-   [x] **Choose an SMTP relay** (port 25 is usually blocked from the
    NAS). Decided 2026-12-21: **Brevo**; DNS (SPF/DKIM/DMARC) at
    Cloudflare.
    Done 2026-12-21: account, sender domain, SMTP key (kept by the owner,
    goes only into the NAS `.env` as `MAIL_PASSWORD`), DNS records.
-   [x] **Ingress:** decided 2026-12-21: router port forward + Synology
    reverse proxy, **DNS only, no Cloudflare proxy**: the app is at
    `https://<app-host>:<public-port>` (the router forwards <public-port> to
    the DSM proxy, as for the other sites; Let's Encrypt certificate on
    the DSM, valid until 2027-01-06). A Cloudflare proxy (Full (strict),
    an Origin Rule to <public-port>) was considered and dropped by the owner: the
    port in the URL is accepted. The app takes the client IP from the
    Synology proxy's `X-Forwarded-For` (trusted: the Docker network).

## 1. Production image (ROADMAP Phase 8)

Done 2026-12-21; details in `deploy/nas/README.md`.

-   [x] `docker/prod/Dockerfile`, multi-stage, build context the
    repository root (`Dockerfile.dockerignore` lets in only `src/` and
    `docker/prod/`, without `.env`, tests or development files): PHP
    8.3-FPM + `pdo_pgsql`, Composer packages without dev, the Vite build;
    runs as `www-data`. Targets `app` and `web` (nginx + `public/`).
-   [x] Production PHP, PHP-FPM and nginx settings; the security headers
    also on the static files nginx serves.
-   [x] Trusted proxies: `X-Forwarded-For` and `X-Forwarded-Proto` from
    the Docker network (172.16.0.0/12) and Cloudflare's ranges
    (`src/config/trustedproxy.php`, `TrustedProxiesTest`).
-   [x] Start-up: `php artisan optimize` (caches built from the
    container's environment). Migrations are a deployment step
    (`php artisan migrate --force`), not run on start.
-   [x] `deploy/nas/compose.yaml`: `web`, `app`, `scheduler`,
    `database`; port `127.0.0.1:8090` only; a fixed network range
    (`DOCKER_SUBNET`, default `172.30.80.0/24`): on the Mac Docker
    picked a 192.168.x.x gateway, which would not be trusted. No queue
    worker: nothing is queued (`QUEUE_CONNECTION=sync`); if the security
    review decides to queue mail (L1), a `queue` service is added.
-   [x] `deploy/nas/build.sh <version>` (linux/amd64, about 7 minutes on
    the Mac) and `check-image.sh`.
-   [x] Local test of the production images with a copy of the dev DB:
    all 117 secrets decrypted with the copied `SECRETS_KEY`; password
    reset email (Mailpit, from `no-reply@<domain>`), reset,
    login, categories page, encrypted history on a secret page; secure
    cookies; security headers; `/build/` cached immutably; other PHP
    files 404, dotfiles 403.

## 2. NAS preparation (owner runs the sudo commands)

-   [x] Check the Compose version: Docker 24.0.2, Compose v2.20.1
    (Container Manager 24.0.2); CPU Intel Xeon E3-1240 V2 (x86_64).
-   [x] Check that `172.30.80.0/24` (`DOCKER_SUBNET`) is not used by
    another Docker network on the NAS: used are 172.17, 172.19, 172.20.
-   [x] Create `/volume1/docker/access-manager/` and `backups/` in it.
    The `docker` shared folder's ACL lets **everyone read** and is
    inherited, so `chmod 600` alone would not protect `.env`: the ACL
    is removed from the folder (`synoacltool -del`, "Linux mode"), then
    `chmod 700`; files created in it get no ACL (tried 2026-12-21).
    Postgres data is a named Docker volume, not a folder: Synology ACLs
    can break Postgres' permission checks.
-   [x] NAS `.env` (`chmod 600`), with `compose.yaml` next to it
    (2026-12-21; `SECRETS_KEY` checked to match dev; still to fill in:
    `MAIL_USERNAME`, and `MAIL_PASSWORD` by the owner):
    -   a **new** `APP_KEY` and a strong DB password;
    -   **the same `SECRETS_KEY` as the dev `.env`** (the secrets are
        encrypted with it), copied file to file with `scp`, never shown
        in chat or committed;
    -   `APP_URL=https://…`, SMTP settings.
-   [ ] Store `SECRETS_KEY` and the `.env` in a password manager:
    without the key a database backup is useless.

## 3. First deployment

-   [x] On the Mac: `docker buildx build --platform linux/amd64`,
    `docker save`, `scp` to the NAS; on the NAS `sudo docker load`.
-   [x] Data:
    1.  stop changing data in the dev app;
    2.  a fresh `pg_dump` of the dev DB (the one in `backups/` is out of
        date);
    3.  `scp` it to the NAS;
    4.  `sudo docker compose up -d database`, restore the dump;
    5.  check: counts of users, categories and secrets; decrypt one
        secret.
-   [x] `sudo docker compose up -d` (`migrate --force` should find
    nothing to do).
-   [x] ~~Test before the reverse proxy, through an SSH tunnel~~: DSM
    does not allow SSH port forwarding (`administratively prohibited`);
    tested on the NAS with curl instead, then live after the switch.
    Done 2026-12-21: version 1.0.0 loaded, dev dump restored (2 users,
    46 categories, 117 secrets, all decrypted), `/up` 200, port only on
    127.0.0.1. Was:
    `ssh -L 8090:127.0.0.1:8090 nas`, then `http://localhost:8090`
    (browsers treat localhost as secure, so secure cookies work).

## 4. Making it reachable

-   [x] Synology reverse proxy: `<app-host>` →
    `localhost:8090` (no temporary host name, decided 2026-12-21: the
    SSH tunnel test above replaces it), with `X-Forwarded-Proto: https`;
    the Cloudflare Origin Certificate. The legacy site stops being
    reachable at this moment, so its final backup comes first (step 5).
-   [x] Test over HTTPS (2026-12-21, on `:<public-port>`, Let's Encrypt): static
    files, headers, no version disclosure; the owner reset their password
    (email through Brevo arrived after authorizing the NAS IP in Brevo's
    "authorized IPs"; with a dynamic IP that review would block mail
    again), logged in, secrets present. Planned: login, logout, timer; categories, create, edit
    and delete a secret; **the password reset email arrives**; headers
    (`no-store`, secure cookie).
-   [ ] Existing users set their passwords with "Forgot your password?"
    (the owner: done 2026-12-21; the other user: open); then tick the
    last item of ROADMAP Phase 6.
-   [x] Check that the app sees the client IP (security events),
    2026-12-21: a login over mobile data was logged with the public
    mobile IP. From the LAN the router's address (<router-ip>) is logged:
    hairpin NAT replaces the source address.
-   [ ] Check that the DSM renews the Let's Encrypt certificate before
    2027-01-06 (HTTP-01 needs port 80 reachable from the internet;
    from the LAN neither 80 nor 443 answered).

## 5. Switch-over and legacy removal

-   [x] A **final backup** of the legacy MariaDB `access` database:
    `/volume1/docker/access-manager/backups/legacy-access-final-2026-12-21.sql`
    (3 tables; as sensitive as plain text: the legacy key is public).
    Made after the switch (the owner switched the DSM proxy first); the
    database was untouched. Then stop the legacy access site.
-   [ ] After 1–2 weeks, remove the access site from `nasWebServer`
    (nginx config, `sites/access`, and the database service if nothing
    else needs it). Needs the owner's explicit approval.

## 6. Operations

-   [x] Backup scripts: `deploy/nas/backup.sh` and `restore-test.sh`,
    both run by the owner on the NAS on 2026-12-21 without errors.
-   [ ] `backup.sh` daily in the Synology Task Scheduler (root), 30 days
    kept; `restore-test.sh` once a month; optional Hyper Backup of
    `backups/` to another device.
-   [x] Updates: `deploy/nas/build.sh`, `upload.sh`, then `update.sh`
    on the NAS (load → `pg_dump` before migrating → `up -d
    --force-recreate` → migrate). Rollback: the previous version and the
    dump. First used for 1.0.1 (nginx: look up the app container in
    Docker's DNS; 1.0.0 answered 502 after only the app container was
    recreated).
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
