#!/bin/sh
# Deploys a version on the NAS (uploaded by deploy/nas/upload.sh):
#
#   sudo sh /volume1/docker/access-manager/update.sh 1.0.1
#
# 1. loads the images; 2. backs up the database (pg_dump into backups/);
# 3. switches APP_VERSION in .env; 4. recreates the stack; 5. runs the
# migrations; 6. checks /up.
#
# Rollback: sudo sh update.sh <previous version> (its images are still
# loaded); if a migration changed the data, restore the backup of step 2.
set -eu

VERSION="${1:?usage: sudo sh update.sh <version>}"
cd /volume1/docker/access-manager

echo "== Loading access-manager $VERSION"
docker load -i "access-manager-$VERSION.tar.gz"

echo "== Backing up the database"
umask 077
backup="backups/before-$VERSION-$(date +%Y%m%d-%H%M%S).sql"
docker compose exec -T database sh -c 'pg_dump -U "$POSTGRES_USER" --no-owner --no-privileges "$POSTGRES_DB"' > "$backup"
chown nagybalint:users "$backup"
ls -l "$backup"

echo "== Switching to $VERSION"
sed -i "s/^APP_VERSION=.*/APP_VERSION=$VERSION/" .env
grep "^APP_VERSION=" .env

echo "== Recreating the stack"
docker compose up -d --force-recreate
docker compose exec -T app php artisan migrate --force

echo "== Checking"
sleep 3
curl -s -o /dev/null -w "/up -> %{http_code}\n" http://127.0.0.1:8090/up

echo "== Done. The file access-manager-$VERSION.tar.gz can be deleted once this version works."
