#!/usr/bin/env bash
# Runs every time the codespace starts: web server and scheduler in the background.
set -euo pipefail

if [ -n "${CODESPACE_NAME:-}" ]; then
    export APP_URL="https://${CODESPACE_NAME}-8000.${GITHUB_CODESPACES_PORT_FORWARDING_DOMAIN}"
fi

mkdir -p storage/logs
setsid nohup php artisan serve --host=0.0.0.0 --port=8000 > storage/logs/serve.log 2>&1 &
setsid nohup php artisan schedule:work > storage/logs/schedule.log 2>&1 &

echo "Booking app: ${APP_URL:-http://localhost:8000}"
