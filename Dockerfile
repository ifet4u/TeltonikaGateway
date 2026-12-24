# syntax=docker/dockerfile:1

# --- Stage 1: Minimal production Composer dependencies ---
FROM composer:2 AS vendor
WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-interaction \
    --no-progress \
    --no-scripts \
    --prefer-dist \
    --optimize-autoloader

COPY . .
RUN composer dump-autoload --no-dev --optimize --no-scripts

# --- Stage 2: Minimal FrankenPHP runtime ---
FROM dunglas/frankenphp:1-php8.4-alpine

# Samo neophodna ekstenzija za čist SIGTERM rad queue:work i schedule:work
RUN install-php-extensions pcntl

ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stack \
    LOG_STACK=stderr,daily \
    LOG_LEVEL=info \
    DB_CONNECTION=sqlite \
    DB_DATABASE=/var/lib/teltonika-gateway/database.sqlite \
    CACHE_STORE=database \
    SESSION_DRIVER=database \
    QUEUE_CONNECTION=database \
    SERVER_NAME=:8080 \
    XDG_DATA_HOME=/tmp/caddy/data \
    XDG_CONFIG_HOME=/tmp/caddy/config

WORKDIR /app

COPY docker/php.ini /usr/local/etc/php/conf.d/99-teltonika-gateway.ini
COPY docker/Caddyfile /etc/caddy/Caddyfile
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

COPY --chown=www-data:www-data . /app
COPY --from=vendor --chown=www-data:www-data /app/vendor /app/vendor

RUN mkdir -p \
        /var/lib/teltonika-gateway \
        /tmp/caddy/data \
        /tmp/caddy/config \
        /app/storage/framework/cache/data \
        /app/storage/framework/sessions \
        /app/storage/framework/views \
        /app/storage/logs \
        /app/bootstrap/cache \
    && chown -R www-data:www-data \
        /var/lib/teltonika-gateway \
        /tmp/caddy \
        /app/storage \
        /app/bootstrap/cache \
    && rm -f /app/bootstrap/cache/*.php \
    && php artisan package:discover --ansi

USER www-data

EXPOSE 8080

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile"]
