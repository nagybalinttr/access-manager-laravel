#!/bin/sh
# Start-up of the app and scheduler containers: build Laravel's caches from
# the environment of this container (.env values are read only here), then
# run the command (php-fpm, or php artisan schedule:work).
#
# Migrations are not run here: two containers start at once. The deploy
# script runs them once (php artisan migrate --force).
set -e

php artisan optimize --no-interaction

exec "$@"
