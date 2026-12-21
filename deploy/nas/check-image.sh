#!/usr/bin/env bash
# Checks a built app image before it leaves the Mac: no secrets, no
# development files, the frontend build is in it.
#
#   deploy/nas/check-image.sh <version>
set -euo pipefail

image="access-manager-app:${1:?usage: check-image.sh <version>}"

docker run --rm --entrypoint sh "$image" -c '
    set -e
    fail=0
    for path in .env tests vendor/pestphp vendor/phpunit vendor/larastan public/hot node_modules; do
        if [ -e "$path" ]; then echo "FAIL: $path is in the image"; fail=1; fi
    done
    # The config cache would contain the keys; it is built when the
    # container starts, from its .env.
    if [ -e bootstrap/cache/config.php ]; then echo "FAIL: a config cache is in the image"; fail=1; fi
    if [ ! -f public/build/manifest.json ]; then echo "FAIL: public/build/manifest.json is missing"; fail=1; fi
    if [ "$(id -un)" != "www-data" ]; then echo "FAIL: runs as $(id -un), not www-data"; fail=1; fi
    php -m | grep -qx pdo_pgsql || { echo "FAIL: pdo_pgsql is missing"; fail=1; }
    [ "$fail" = 0 ] && echo "OK: $(php -r "echo PHP_VERSION;"), image clean"
    exit $fail
'
