#!/bin/sh
# Container start-up for the Laravel image (web and scheduler).
# The .env values only exist at run time, so the config/route/view caches are
# built here, not in the Dockerfile.
set -e

cd /var/www/html

if [ -z "$APP_KEY" ]; then
    echo "APP_KEY is not set — copy it from your .env (php artisan key:generate --show)" >&2
    exit 1
fi

php artisan config:cache
php artisan route:cache
php artisan view:cache

# Migrations are opt-in: the database is the real Supabase one. Run them on
# purpose with: docker compose run --rm web php artisan migrate --force
if [ "$RUN_MIGRATIONS" = "true" ]; then
    php artisan migrate --force
fi

# Caches above were written as root; Apache runs as www-data
chown -R www-data:www-data storage bootstrap/cache

exec "$@"
