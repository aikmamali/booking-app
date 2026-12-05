#!/usr/bin/env bash
# Runs every time the codespace starts: web server and scheduler in the background.
set -euo pipefail

[ -f .env ] && bash .devcontainer/env.sh
php artisan config:clear >/dev/null

mkdir -p storage/logs
setsid nohup php artisan serve --host=0.0.0.0 --port=8000 > storage/logs/serve.log 2>&1 &
setsid nohup php artisan schedule:work > storage/logs/schedule.log 2>&1 &

echo "Booking app: $(grep ^APP_URL= .env | cut -d= -f2-)"
