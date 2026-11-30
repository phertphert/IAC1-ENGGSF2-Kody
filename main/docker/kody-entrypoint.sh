#!/bin/sh
set -eu

mkdir -p /var/www/html/storage/app/private \
    /var/www/html/storage/framework/cache \
    /var/www/html/storage/framework/sessions \
    /var/www/html/storage/framework/views \
    /var/www/html/storage/logs

chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

# Render mounts Secret Files under /etc/secrets owned by root with restricted permissions.
# Stage a www-data-readable copy (with normalized LF line endings) so migrations, workers,
# and Apache PHP processes can all verify PostgreSQL TLS certificates.
if [ -n "${DB_SSLROOTCERT:-}" ]; then
    if [ ! -f "$DB_SSLROOTCERT" ]; then
        echo "ERROR: DB_SSLROOTCERT file not found at '$DB_SSLROOTCERT'." >&2
        if [ -d /etc/secrets ]; then
            echo "Files available in /etc/secrets:" >&2
            ls -la /etc/secrets >&2 || true
        fi
        exit 1
    fi

    staged_ca="/tmp/kody-db-sslrootcert.crt"
    tr -d '\r' < "$DB_SSLROOTCERT" > "$staged_ca"
    chown www-data:www-data "$staged_ca"
    chmod 600 "$staged_ca"

    if ! grep -q -- '-----BEGIN CERTIFICATE-----' "$staged_ca"; then
        echo "ERROR: DB_SSLROOTCERT '$DB_SSLROOTCERT' is empty or not a valid PEM certificate (missing -----BEGIN CERTIFICATE-----)." >&2
        exit 1
    fi

    export DB_SSLROOTCERT="$staged_ca"
fi

if [ "${KODY_AUTO_MIGRATE:-false}" = "true" ]; then
    su -s /bin/sh www-data -c "php /var/www/html/artisan migrate --force --no-interaction"
    su -s /bin/sh www-data -c "php /var/www/html/artisan db:seed --class=TowerLevelSeeder --force --no-interaction"
fi

if [ "${KODY_EMBEDDED_WORKER:-false}" = "true" ]; then
    worker_pid=""
    scheduler_pid=""
    judge0_pid=""
    apache_pid=""

    cleanup() {
        [ -n "$worker_pid" ] && kill "$worker_pid" 2>/dev/null || true
        [ -n "$judge0_pid" ] && kill "$judge0_pid" 2>/dev/null || true
        [ -n "$scheduler_pid" ] && kill "$scheduler_pid" 2>/dev/null || true
    }
    shutdown() {
        [ -n "$apache_pid" ] && kill -TERM "$apache_pid" 2>/dev/null || true
        cleanup
    }
    trap shutdown TERM INT

    (
        while true; do
            su -s /bin/sh www-data -c "php /var/www/html/artisan queue:work database --queue=payments,notifications,default --sleep=3 --tries=3 --timeout=60 --max-time=3600 --no-interaction" || true
            sleep 3
        done
    ) &
    worker_pid=$!

    if [ "${JUDGE0_ENABLED:-false}" = "true" ]; then
        (
            while true; do
                su -s /bin/sh www-data -c "php /var/www/html/artisan queue:work database --queue=code-execution --sleep=3 --tries=3 --timeout=60 --max-time=3600 --no-interaction" || true
                sleep 3
            done
        ) &
        judge0_pid=$!
    fi

    (
        while true; do
            su -s /bin/sh www-data -c "php /var/www/html/artisan schedule:run --no-interaction" >/dev/null 2>&1 || true
            sleep 60
        done
    ) &
    scheduler_pid=$!

    apache2-foreground &
    apache_pid=$!
    status=0
    wait "$apache_pid" || status=$?
    cleanup
    exit "$status"
fi

exec apache2-foreground
