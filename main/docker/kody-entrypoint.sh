#!/bin/sh
set -eu

mkdir -p /var/www/html/storage/app/private \
    /var/www/html/storage/framework/cache \
    /var/www/html/storage/framework/sessions \
    /var/www/html/storage/framework/views \
    /var/www/html/storage/logs

chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

if [ "${KODY_AUTO_MIGRATE:-false}" = "true" ]; then
    su -s /bin/sh www-data -c "php /var/www/html/artisan migrate --force --no-interaction"
    su -s /bin/sh www-data -c "php /var/www/html/artisan db:seed --class=TowerLevelSeeder --force --no-interaction"
fi

if [ "${KODY_EMBEDDED_WORKER:-false}" = "true" ]; then
    worker_pid=""
    scheduler_pid=""

    cleanup() {
        [ -n "$worker_pid" ] && kill "$worker_pid" 2>/dev/null || true
        [ -n "$scheduler_pid" ] && kill "$scheduler_pid" 2>/dev/null || true
    }
    trap cleanup TERM INT

    (
        while true; do
            su -s /bin/sh www-data -c "php /var/www/html/artisan queue:work database --queue=payments,notifications,default --sleep=3 --tries=3 --timeout=60 --max-time=3600 --no-interaction" || true
            sleep 3
        done
    ) &
    worker_pid=$!

    (
        while true; do
            su -s /bin/sh www-data -c "php /var/www/html/artisan schedule:run --no-interaction" >/dev/null 2>&1 || true
            sleep 60
        done
    ) &
    scheduler_pid=$!

    apache2-foreground &
    apache_pid=$!
    wait "$apache_pid"
    status=$?
    cleanup
    exit "$status"
fi

exec apache2-foreground
