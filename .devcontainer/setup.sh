#!/usr/bin/env bash
# Runs once when the codespace is created: dependencies, assets, database with demo data.
set -euo pipefail

[ -f .env ] || cp .env.example .env
bash .devcontainer/env.sh

composer install --no-interaction --no-progress
npm ci --no-audit --no-fund
npm run build

grep -q '^APP_KEY=base64:' .env || php artisan key:generate --force

echo "Waiting for MySQL..."
until php -r 'new PDO("mysql:host=mysql;port=3306", "root", "password");' 2>/dev/null; do sleep 2; done

php artisan migrate:fresh --seed --force
php artisan storage:link || true
