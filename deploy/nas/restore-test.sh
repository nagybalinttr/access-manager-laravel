#!/bin/sh
# Checks that a backup can be restored, without touching the live
# database: loads it into a temporary database in the same Postgres
# container, prints the row counts, drops the temporary database.
#
#   sudo sh /volume1/docker/access-manager/restore-test.sh            # newest daily backup
#   sudo sh /volume1/docker/access-manager/restore-test.sh backups/<file>
set -eu

PATH=/usr/local/bin:/usr/bin:/bin:$PATH
cd /volume1/docker/access-manager

file="${1:-$(ls -t backups/daily-*.sql.gz | head -n 1)}"
echo "== Restoring $file into restore_test"

psql_in_db() {
    docker compose exec -T database sh -c "psql -q -v ON_ERROR_STOP=1 -U \"\$POSTGRES_USER\" -d $1"
}

echo 'drop database if exists restore_test; create database restore_test;' | psql_in_db postgres
case "$file" in
    *.gz) gzip -dc "$file" ;;
    *) cat "$file" ;;
esac | psql_in_db restore_test > /dev/null

echo 'select (select count(*) from users) as users, (select count(*) from categories) as categories, (select count(*) from secrets) as secrets;' \
    | docker compose exec -T database sh -c 'psql -U "$POSTGRES_USER" -d restore_test'

echo 'drop database restore_test;' | psql_in_db postgres
echo "== OK: the backup restores; the temporary database is dropped"
