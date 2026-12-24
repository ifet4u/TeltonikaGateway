#!/bin/sh
set -eu

mkdir -p \
    /var/lib/teltonika-gateway \
    /tmp/caddy/data \
    /tmp/caddy/config \
    /app/storage/framework/cache/data \
    /app/storage/framework/sessions \
    /app/storage/framework/views \
    /app/storage/logs \
    /app/bootstrap/cache

if [ "${APP_ENV:-production}" = "production" ] && [ -z "${APP_KEY:-}" ]; then
    echo "GRESKA: APP_KEY nije postavljen! Generisi ga sa: echo \"APP_KEY=base64:\$(openssl rand -base64 32)\" i upisi u .env ili environment variables." >&2
    exit 1
fi

DB_FILE="${DB_DATABASE:-/var/lib/teltonika-gateway/database.sqlite}"
if [ ! -f "$DB_FILE" ]; then
    touch "$DB_FILE"
fi

if [ -n "${APP_KEY:-}" ]; then
    php artisan config:cache --no-interaction >/dev/null
    php artisan route:cache --no-interaction >/dev/null
    php artisan view:cache --no-interaction >/dev/null
fi

if [ "${RUN_MIGRATIONS:-0}" = "1" ]; then
    php artisan migrate --force --no-interaction
    php artisan db:seed --force --no-interaction
fi

exec "$@"
