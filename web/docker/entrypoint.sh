#!/bin/sh
set -e

cd /var/www/html

CONTAINER_ROLE="${CONTAINER_ROLE:-web}"

run_as_www_data() {
    if [ "$(id -u)" = "0" ]; then
        if command -v setpriv >/dev/null 2>&1; then
            exec setpriv --reuid="$(id -u www-data)" --regid="$(id -g www-data)" --clear-groups "$@"
        elif command -v gosu >/dev/null 2>&1; then
            exec gosu www-data "$@"
        else
            exec su -s /bin/sh www-data -c 'exec "$@"' sh "$@"
        fi
    fi

    exec "$@"
}

mkdir -p storage/framework/sessions storage/framework/views storage/framework/cache storage/logs bootstrap/cache
if [ "$(id -u)" = "0" ]; then
    chown -R www-data:www-data storage bootstrap/cache
fi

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

if [ "$(id -u)" = "0" ]; then
    chown -R www-data:www-data storage bootstrap/cache
fi

case "$CONTAINER_ROLE" in
    web)
        php-fpm -D
        exec nginx -g "daemon off;"
        ;;
    worker)
        run_as_www_data php artisan queue:work --sleep=3 --tries=3 --max-time=3600
        ;;
    scheduler)
        run_as_www_data php artisan schedule:work
        ;;
    *)
        echo "Unknown CONTAINER_ROLE: $CONTAINER_ROLE (expected: web, worker, scheduler)" >&2
        exit 1
        ;;
esac
