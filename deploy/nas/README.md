# Deploying to the Synology NAS

The production stack runs on the NAS as its own Docker Compose project in
`/volume1/docker/access-manager/`. The plan, the decisions and the
progress are in [`docs/deployment-plan.md`](../../docs/deployment-plan.md).

| File | Purpose |
|------|---------|
| `../../docker/prod/` | Production images: `Dockerfile` (targets `app` and `web`), PHP, PHP-FPM and nginx settings, start-up script |
| `compose.yaml` | The stack on the NAS: `web`, `app`, `scheduler`, `database` |
| `.env.example` | Settings of the stack; copied to `.env` on the NAS |
| `build.sh` | Builds both images for linux/amd64, checks them, saves them to `dist/` |
| `check-image.sh` | Checks a built app image: no secrets or development files |
| `upload.sh` | Copies a built version and the NAS scripts to the NAS |
| `update.sh` | On the NAS: loads a version, backs up the database, switches to it, migrates |
| `backup.sh` | On the NAS, daily (Task Scheduler): compressed `pg_dump`, checked, 30 days kept |
| `restore-test.sh` | On the NAS: restores a backup into a temporary database and prints the row counts |

## How a request reaches the app

```text
browser ─HTTPS :<public-port>─> router ─> Synology reverse proxy (Let's Encrypt)
        ─HTTP─> 127.0.0.1:8090 (web: nginx) ─FastCGI─> app (PHP-FPM)
```

The URL is `https://<app-host>:<public-port>` (DNS only, no
Cloudflare proxy). The app trusts the `X-Forwarded-For` and
`X-Forwarded-Proto` headers of the Docker network only (and of
Cloudflare's ranges, in case it is ever put behind Cloudflare;
`src/config/trustedproxy.php`), so it sees the client IP and HTTPS. The stack's network range is fixed
(`DOCKER_SUBNET`) inside the trusted `172.16.0.0/12`.

## Building a version

On the Mac, from a clean, committed working tree:

```bash
deploy/nas/build.sh 1.0.0
```

It builds `access-manager-app:1.0.0` and `access-manager-web:1.0.0`
(about 7 minutes on Apple silicon: amd64 is emulated), runs
`check-image.sh`, and writes `deploy/nas/dist/access-manager-1.0.0.tar`
(gitignored).

What the images contain:

- `app`: PHP 8.3-FPM with `pdo_pgsql`, the code, the Composer packages
  without the development ones, and the Vite build. Runs as `www-data`.
  On start it builds Laravel's caches from its environment
  (`php artisan optimize`); it never contains `.env`.
- `web`: nginx with `public/` only. Static files get the security
  headers; everything else goes to `index.php`.

Migrations are not run on start (two containers start at once); the
deployment runs them once: `php artisan migrate --force`.

nginx looks up the `app` container in Docker's DNS when needed
(`resolver 127.0.0.11`), so recreating only the app container does not
leave nginx sending to its old address (that gave a 502 in 1.0.0).

## Deploying a version

```bash
# on the Mac, after committing
deploy/nas/build.sh 1.0.1
NAS=<user>@<nas-address> deploy/nas/upload.sh 1.0.1
# on the NAS
sudo sh /volume1/docker/access-manager/update.sh 1.0.1
```

`update.sh` backs up the database into `backups/before-<version>-<time>.sql`
before migrating. Rollback: `sudo sh update.sh <previous version>`; if a
migration changed the data, restore that backup too.

## Backups

`backup.sh` runs every day from the Synology Task Scheduler (Control
Panel → Task Scheduler → Scheduled Task → User-defined script; user
`root`; daily; command `sh /volume1/docker/access-manager/backup.sh`;
email on abnormal termination). It writes
`backups/daily-<date>-<time>.sql.gz`, keeps it only if the dump is
complete, and deletes daily backups older than 30 days; `before-*` and
`legacy-*` files are never deleted.

Check a backup once a month, without touching the live database:

```bash
sudo sh /volume1/docker/access-manager/restore-test.sh
```

The secrets in a backup are encrypted with `SECRETS_KEY`: keep the key in
the password manager, never next to the backups. The backups are on the
same NAS as the database; Hyper Backup of `backups/` to another device
protects against losing the NAS.

Restoring for real: stop `app` and `scheduler`, drop and recreate the
database, load the dump the way `restore-test.sh` does, start the stack.

## On the NAS

`/volume1/docker/access-manager/` (owner `nagybalint`, `700`, no Synology
ACL: the `docker` shared folder's ACL lets everyone read):

- `.env` (`600`) and `compose.yaml`;
- `update.sh`, `backup.sh`, `restore-test.sh` (copied by `upload.sh`);
- `backups/`: daily dumps, dumps before each update, the final legacy
  dump;
- `access-manager-<version>.tar.gz`: uploaded versions.

The Postgres data is in the named volume `access-manager_postgres_data`.
SSH port forwarding is not allowed by DSM, so the app cannot be reached
through an SSH tunnel; the DSM reverse proxy is the way in.
