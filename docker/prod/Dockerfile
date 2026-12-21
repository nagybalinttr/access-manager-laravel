# Production images (docs/deployment-plan.md). Build context: the
# repository root; Dockerfile.dockerignore next to this file keeps out
# everything but src/ and docker/prod/. Two final images, both with the
# code built in:
#
#   docker buildx build -f docker/prod/Dockerfile --target app -t access-manager-app:<version> .
#   docker buildx build -f docker/prod/Dockerfile --target web -t access-manager-web:<version> .
#
# The development setup (docker-compose.yml, docker/php) is separate.

# --- PHP with the extensions the app needs ----------------------------
FROM php:8.3-fpm-bookworm AS base

RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends libpq-dev libicu-dev libzip-dev; \
    docker-php-ext-install -j"$(nproc)" pdo_pgsql intl zip bcmath opcache; \
    apt-mark manual libpq5 libicu72 libzip4; \
    apt-get purge -y libpq-dev libicu-dev libzip-dev; \
    apt-get autoremove -y; \
    rm -rf /var/lib/apt/lists/*

COPY docker/prod/php.ini /usr/local/etc/php/conf.d/zz-prod.ini
COPY docker/prod/php-fpm.conf /usr/local/etc/php-fpm.d/zz-prod.conf

WORKDIR /var/www/html

# --- Composer packages, without the development ones -------------------
FROM base AS vendor

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY src/composer.json src/composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist

# --- Frontend build (Vite) ---------------------------------------------
FROM node:22-alpine AS assets

WORKDIR /app
COPY src/package.json src/package-lock.json ./
RUN npm ci
COPY src/vite.config.js src/tsconfig.json ./
COPY src/resources ./resources
COPY src/public ./public
RUN npm run build

# --- The application: PHP-FPM ------------------------------------------
FROM base AS app

COPY --chown=www-data:www-data src/ ./
COPY --from=vendor --chown=www-data:www-data /var/www/html/vendor ./vendor
COPY --from=assets --chown=www-data:www-data /app/public/build ./public/build
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

RUN set -eux; \
    composer dump-autoload --no-dev --optimize --classmap-authoritative --no-interaction --no-scripts; \
    php artisan package:discover; \
    rm /usr/local/bin/composer; \
    mkdir -p storage/logs storage/framework/cache/data storage/framework/sessions storage/framework/views bootstrap/cache; \
    chown -R www-data:www-data storage bootstrap/cache

COPY --chmod=755 docker/prod/entrypoint.sh /usr/local/bin/app-entrypoint

USER www-data

ENTRYPOINT ["app-entrypoint"]
CMD ["php-fpm"]

# --- nginx with the public files ----------------------------------------
FROM nginx:1.30-alpine AS web

COPY docker/prod/nginx.conf /etc/nginx/conf.d/default.conf
COPY docker/prod/security-headers.conf /etc/nginx/snippets/security-headers.conf
COPY --from=app /var/www/html/public /var/www/html/public
