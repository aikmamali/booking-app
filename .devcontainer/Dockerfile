# Codespaces / dev container for trying the app (not used in production).
FROM mcr.microsoft.com/devcontainers/php:1-8.3-bookworm

# The base image ships a Yarn apt source whose signing key often fails, which breaks
# apt-get update. We use npm, so drop it before installing the PHP extensions.
RUN rm -f /etc/apt/sources.list.d/yarn.list \
    && apt-get update \
    && apt-get install -y --no-install-recommends libicu-dev libzip-dev default-mysql-client \
    && docker-php-ext-install pdo_mysql bcmath intl zip \
    && rm -rf /var/lib/apt/lists/*
