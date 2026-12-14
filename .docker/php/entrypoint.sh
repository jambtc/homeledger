#!/bin/bash
set -euo pipefail

wait_for_db() {
    local host="${DB_HOST:-db}"
    local port="${DB_PORT:-3306}"
    echo "[entrypoint] Waiting for database ${host}:${port}..."
    local attempts=0
    until php -r "exit(@fsockopen('${host}', ${port}) ? 0 : 1);" >/dev/null 2>&1; do
        sleep 1
        attempts=$((attempts+1))
        if [ $attempts -ge 120 ]; then
            echo "[entrypoint] Warning: database still unreachable after ${attempts}s" >&2
            break
        fi
    done
    echo "[entrypoint] Database reachable."
}

run_composer() {
    if [ ! -f vendor/autoload.php ]; then
        echo "[entrypoint] Installing PHP dependencies..."
        composer install --no-interaction --prefer-dist --optimize-autoloader
    else
        echo "[entrypoint] Composer dependencies already present."
    fi
}

ensure_writable() {
    cp web/bundles/sw/sw.js web/sw.js
    for dir in runtime runtime/cache runtime/logs web/assets; do
        mkdir -p "$dir"
        chown -R www-data:www-data "$dir"
        chmod -R 775 "$dir"
    done
    if [ -f web/sw.js ]; then
        chmod 0664 web/sw.js
        chown www-data:www-data web/sw.js
    fi
    echo "[entrypoint] Writable paths ready."
}

run_migrations() {
    echo "[entrypoint] Running migrations..."
    php yii migrate/up --interactive=0 || echo "[entrypoint] Migration failed — check DB connection."
}

cd /var/www

run_composer
ensure_writable
wait_for_db
run_migrations

exec "$@"
