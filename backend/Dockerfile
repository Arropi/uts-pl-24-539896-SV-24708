# Stage 1: Install production PHP dependencies with pinned Composer
FROM composer:2.8.12 AS vendor

WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-interaction \
    --no-scripts \
    --no-progress \
    --prefer-dist \
    --ignore-platform-reqs

COPY app ./app
COPY database ./database
RUN composer dump-autoload --optimize --no-dev --no-scripts

# Stage 2: Minimal FrankenPHP Alpine runtime (pinned patch versions, non-root)
FROM dunglas/frankenphp:1.14.1-php8.3.37-alpine AS production

# Install only required PHP extensions (avoid unused pdo_pgsql/llvm bloat)
RUN install-php-extensions \
    pdo_mysql \
    zip \
    intl \
    pcntl \
    bcmath

WORKDIR /app

# Copy application source and vendor with explicit non-root ownership
COPY --chown=www-data:www-data . .
COPY --from=vendor --chown=www-data:www-data /app/vendor ./vendor

# Ensure writable runtime directories for Laravel and FrankenPHP/Caddy
RUN mkdir -p \
        /app/storage/framework/cache/data \
        /app/storage/framework/sessions \
        /app/storage/framework/views \
        /app/storage/logs \
        /app/bootstrap/cache \
        /data/caddy \
        /config/caddy \
    && rm -f /app/bootstrap/cache/*.php \
    && chown -R www-data:www-data /app/storage /app/bootstrap/cache /data /config \
    && chmod -R 775 /app/storage /app/bootstrap/cache

ENV XDG_DATA_HOME=/data \
    XDG_CONFIG_HOME=/config

USER www-data

RUN php artisan package:discover --ansi

EXPOSE 8000

CMD ["frankenphp", "php-server", "--listen", ":8000", "--root", "public/"]
