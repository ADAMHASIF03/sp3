#!/usr/bin/env bash
#
# Container entrypoint. One image, three roles — selected by CONTAINER_ROLE:
#
#   app        php-fpm (default)
#   queue      php artisan queue:work   — this is where PDF exports run
#   scheduler  php artisan schedule:work
#
set -euo pipefail

cd /var/www/html

ROLE="${CONTAINER_ROLE:-app}"

log() { printf '[entrypoint] %s\n' "$*"; }

# ---------------------------------------------------------------------------
# Wait for backing services. Compose healthchecks cover most of this, but a
# MariaDB that accepts TCP before it finishes InnoDB recovery will still refuse
# queries, and a failed migrate on boot is a bad way to find that out.
# ---------------------------------------------------------------------------
wait_for() {
    local host=$1 port=$2 label=$3 tries=${4:-60}

    log "waiting for ${label} (${host}:${port})…"
    for ((i = 1; i <= tries; i++)); do
        if (exec 3<>"/dev/tcp/${host}/${port}") 2>/dev/null; then
            exec 3<&- 3>&-
            log "${label} is up"
            return 0
        fi
        sleep 2
    done

    log "ERROR: ${label} never became reachable after $((tries * 2))s"
    return 1
}

wait_for "${DB_HOST:-mariadb}" "${DB_PORT:-3306}" "database"

if [[ -n "${REDIS_HOST:-}" && "${REDIS_HOST}" != "127.0.0.1" ]]; then
    wait_for "${REDIS_HOST}" "${REDIS_PORT:-6379}" "redis"
fi

# ---------------------------------------------------------------------------
# Writable paths. The image ships these, but a bind-mounted or newly created
# volume can arrive empty and root-owned.
# ---------------------------------------------------------------------------
mkdir -p \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/app/public \
    storage/logs \
    bootstrap/cache

chown -R www-data:www-data storage bootstrap/cache

# ---------------------------------------------------------------------------
# Warm the caches. Deliberately at runtime, not build time: config:cache bakes
# .env values into bootstrap/cache/config.php, and .env is not in the image.
#
# Each role caches into its own container filesystem — they share no volume
# here, so all three need this, not just the web role.
# ---------------------------------------------------------------------------
log "optimising (role: ${ROLE})…"

gosu www-data php artisan package:discover --ansi
gosu www-data php artisan config:cache
gosu www-data php artisan view:cache

# route:cache fails hard if any route uses a Closure. Non-fatal — you lose a
# few ms per request, not the deploy.
if ! gosu www-data php artisan route:cache 2>/dev/null; then
    log "WARNING: route:cache skipped (closure-based route in routes/*.php?)"
fi

gosu www-data php artisan event:cache || true

# ---------------------------------------------------------------------------
# Migrations — app role only, so three containers don't race the same tables.
# ---------------------------------------------------------------------------
if [[ "${ROLE}" == "app" && "${RUN_MIGRATIONS:-false}" == "true" ]]; then
    log "running migrations…"
    gosu www-data php artisan migrate --force
fi

# ---------------------------------------------------------------------------
# Dispatch
# ---------------------------------------------------------------------------
case "${ROLE}" in
    app)
        log "starting php-fpm"
        # Master stays root so it can bind and fork; workers drop to www-data
        # per the pool config in zz-www.conf.
        exec "$@"
        ;;

    queue)
        log "starting queue worker"
        # --max-jobs / --max-time recycle the worker so a leaked Chromium
        # process or a slow memory creep can't accumulate across a whole day.
        exec gosu www-data php artisan queue:work \
            --queue="${QUEUE_NAMES:-default}" \
            --sleep=3 \
            --tries=3 \
            --backoff=10 \
            --timeout="${QUEUE_TIMEOUT:-180}" \
            --max-jobs=250 \
            --max-time=3600
        ;;

    scheduler)
        log "starting scheduler"
        exec gosu www-data php artisan schedule:work
        ;;

    *)
        log "ERROR: unknown CONTAINER_ROLE '${ROLE}' (expected app|queue|scheduler)"
        exit 1
        ;;
esac
