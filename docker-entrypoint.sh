#!/usr/bin/env bash
set -e

# Ensure SQLite database file exists
if [ ! -f /var/www/html/database/database.sqlite ]; then
    touch /var/www/html/database/database.sqlite
fi

# Ensure .env exists for artisan commands if env vars are injected by platform
if [ ! -f /var/www/html/.env ]; then
    cp /var/www/html/.env.example /var/www/html/.env
fi

# Generate APP_KEY if not provided in environment
if [ -z "${APP_KEY}" ]; then
    php /var/www/html/artisan key:generate --force
fi

# Run migrations and seed demo data if users table is empty
php /var/www/html/artisan migrate --force
php /var/www/html/artisan db:seed --force || true

# Clear & cache config/routes/views cleanly
php /var/www/html/artisan config:clear
php /var/www/html/artisan route:cache
php /var/www/html/artisan view:cache

PORT="${PORT:-10000}"
exec php /var/www/html/artisan serve --host=0.0.0.0 --port="${PORT}"
