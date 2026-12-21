#!/usr/bin/env bash
set -euo pipefail

ROOT="/var/www"
TMP_CRON="/tmp/homeledger-cron"
CRON_TZ="${CRON_TZ:-Europe/Rome}"
FLOCK="$(command -v flock || true)"
LOCKS="$ROOT/runtime/locks"
LOGS="$ROOT/runtime/logs"

require_command() {
    local command_name="$1"
    if ! command -v "$command_name" >/dev/null 2>&1; then
        echo "[cron] missing command: $command_name" >&2
        echo "[cron] rebuild image: docker compose build --no-cache cron php && docker compose up -d cron php" >&2
        exit 127
    fi
}

require_command crontab
require_command cron
require_command php

mkdir -p "$LOCKS" "$LOGS"

register_job() {
    local enabled="$1" schedule="$2" cmd="$3" label="$4"
    if [[ "$enabled" != "1" ]]; then
        echo "[cron] disabled: $label"
        return
    fi
    local guarded="mkdir -p $LOCKS $LOGS"
    if [[ -n "$FLOCK" ]]; then
        guarded+=" && $FLOCK -n $LOCKS/${label}.lock -c 'cd $ROOT && $cmd'"
    else
        guarded+=" && cd $ROOT && $cmd"
    fi
    echo "$schedule $guarded >> $LOGS/${label}.log 2>&1" >> "$TMP_CRON"
    touch "$LOGS/${label}.log"
    echo "[cron] enabled: $label ($schedule)"
}

# ── Build crontab ────────────────────────────────────────────────────────
{
    echo "SHELL=/bin/bash"
    echo "PATH=/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin"
    echo "CRON_TZ=${CRON_TZ}"
    # Il cron daemon non eredita le env del container — le esportiamo esplicitamente.
    # Solo variabili con un valore: una riga "NOME=" vuota fa rifiutare l'intero crontab.
    printenv | grep -E '^((DB|YII|MAIL)_[A-Za-z0-9_]+|APP_ENV|APP_SECRET_HASH_KEY|COOKIE_VALIDATION_KEY)=.'
} > "$TMP_CRON"

register_job \
    "${CRON_ENABLE_INSTALLMENTS:-1}" \
    "${CRON_INSTALLMENTS_SCHEDULE:-0 1 * * *}" \
    "php yii installments/generate" \
    "installments-generate"

register_job \
    "${CRON_ENABLE_EMAIL_IMPORT:-0}" \
    "${CRON_EMAIL_IMPORT_SCHEDULE:-*/5 * * * *}" \
    "php yii email-import/poll" \
    "email-import-poll"

register_job \
    "${CRON_ENABLE_USER_CLEANUP:-1}" \
    "${CRON_USER_CLEANUP_SCHEDULE:-0 * * * *}" \
    "php yii user-cleanup/purge-deletions" \
    "user-cleanup-purge-deletions"

register_job \
    "${CRON_ENABLE_USER_CLEANUP:-1}" \
    "${CRON_USER_CLEANUP_SCHEDULE:-0 * * * *}" \
    "php yii user-cleanup/purge-unactivated" \
    "user-cleanup-purge-unactivated"

crontab "$TMP_CRON"

LOADED="$(grep -Ecv '^(#|$|[A-Za-z_][A-Za-z0-9_]*=)' "$TMP_CRON" || true)"
echo "[cron] ${LOADED} job(s) loaded."

cleanup() {
    [[ -n "${CRON_PID:-}" ]] && kill "$CRON_PID" 2>/dev/null || true
    [[ -n "${TAIL_PID:-}" ]] && kill "$TAIL_PID" 2>/dev/null || true
}
trap cleanup EXIT INT TERM

echo "[cron] Starting cron daemon (TZ=${CRON_TZ})"
cron -f &
CRON_PID=$!

tail -n 0 -F "$LOGS/installments-generate.log" "$LOGS/email-import-poll.log" "$LOGS/user-cleanup-purge-deletions.log" "$LOGS/user-cleanup-purge-unactivated.log" 2>/dev/null &
TAIL_PID=$!

wait -n "$CRON_PID" "$TAIL_PID"
