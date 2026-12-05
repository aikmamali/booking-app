#!/usr/bin/env bash
# Writes the codespace demo settings into .env. Container environment variables do not
# reach every process (e.g. the VS Code terminal), so .env must hold them itself.
set -euo pipefail

set_env() {
    if grep -q "^$1=" .env; then
        sed -i "s|^$1=.*|$1=$2|" .env
    else
        echo "$1=$2" >> .env
    fi
}

set_env APP_ENV local
set_env APP_DEBUG true
set_env DB_HOST mysql
set_env DB_DATABASE booking
set_env DB_USERNAME root
set_env DB_PASSWORD password
# Demo only: emails and SMS go to storage/logs, jobs run at once.
set_env MAIL_MAILER log
set_env QUEUE_CONNECTION sync
# The Codespaces port forwarder is an HTTPS proxy in front of the app.
set_env TRUSTED_PROXIES '*'
# Demo only: staff sign in without the authenticator app. Never in production.
set_env TWO_FACTOR_ENFORCED false

if [ -n "${CODESPACE_NAME:-}" ]; then
    set_env APP_URL "https://${CODESPACE_NAME}-8000.${GITHUB_CODESPACES_PORT_FORWARDING_DOMAIN}"
fi
