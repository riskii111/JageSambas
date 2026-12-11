#!/bin/sh
set -e

cd /var/www/html

CONTAINER_ROLE="${CONTAINER_ROLE:-web}"

mkdir -p storage/framework/sessions storage/framework/views storage/framework/cache storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

if [ ! -e public/storage ]; then
    php artisan storage:link --no-interaction || true
fi

if [ -n "${APP_KEY:-}" ] && [ "${APP_ENV:-production}" = "production" ]; then
    php artisan config:cache
    php artisan route:cache
    php artisan view:cache
fi

if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    php artisan migrate --force --no-interaction
fi

case "$CONTAINER_ROLE" in
    web)
        php-fpm -D
        exec nginx -g "daemon off;"
        ;;
    worker)
        exec php artisan queue:work --sleep=3 --tries=3 --max-time=3600
        ;;
    scheduler)
        exec php artisan schedule:work
        ;;
    *)
        echo "Unknown CONTAINER_ROLE: $CONTAINER_ROLE (expected: web, worker, scheduler)" >&2
        exit 1
        ;;
esac
