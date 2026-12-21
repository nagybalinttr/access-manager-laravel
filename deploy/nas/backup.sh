#!/bin/sh
# Daily database backup on the NAS. Synology Task Scheduler runs it as
# root every day (deploy/nas/README.md):
#
#   sh /volume1/docker/access-manager/backup.sh
#
# Writes backups/daily-<date>-<time>.sql.gz (owner nagybalint, 600),
# checks it, and deletes daily backups older than KEEP_DAYS. Other files
# in backups/ (before-<version>-…, legacy-…) are never deleted.
#
# The dump file itself is not encrypted, but the secrets in it are, with
# SECRETS_KEY: without the key they cannot be read. Keep the key in the
# password manager, never next to the backups.
set -eu

PATH=/usr/local/bin:/usr/bin:/bin:$PATH
KEEP_DAYS=30
DIR=/volume1/docker/access-manager
OWNER=nagybalint

cd "$DIR"
umask 077

file="backups/daily-$(date +%Y%m%d-%H%M%S).sql.gz"
docker compose exec -T database sh -c 'pg_dump -U "$POSTGRES_USER" --no-owner --no-privileges "$POSTGRES_DB"' | gzip > "$file.part"

# A complete dump ends with this line; a broken one would be kept as .part.
gzip -t "$file.part"
gzip -dc "$file.part" | tail -n 5 | grep -q "PostgreSQL database dump complete"
mv "$file.part" "$file"
chown "$OWNER:users" "$file"

ls -l "$file"
find backups -maxdepth 1 -name 'daily-*.sql.gz' -mtime +"$KEEP_DAYS" -print -delete
