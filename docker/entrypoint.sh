#!/bin/sh
set -e
cd /var/www/html

# SQLite lives on the /data volume so it survives rebuilds.
if [ ! -f /data/database.sqlite ]; then
    touch /data/database.sqlite
    FRESH=1
fi
chown www-data:www-data /data /data/database.sqlite

if [ "${RUN_MIGRATIONS:-0}" = "1" ]; then
    php artisan package:discover --ansi
    php artisan migrate --force
    if [ "${FRESH:-0}" = "1" ] && [ "${SEED_ON_FIRST_BOOT:-0}" = "1" ]; then
        php artisan db:seed --force
    fi
fi

php artisan config:cache
php artisan route:cache
php artisan view:cache

# Make sure cache files written by root are readable by Apache.
chown -R www-data:www-data storage bootstrap/cache /data

exec "$@"
