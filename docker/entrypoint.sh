#!/bin/sh
set -e
cd /var/www/html
as_www() { su-exec www-data "$@"; }

chown -R www-data:www-data storage
if [ -n "${BACKUP_PATH:-}" ]; then
    mkdir -p "$BACKUP_PATH" && chown www-data:www-data "$BACKUP_PATH" && chmod 700 "$BACKUP_PATH"
fi

if [ "$1" = "php-fpm" ]; then
    # Share the built public assets with the nginx container.
    mkdir -p /srv/public && cp -a public/. /srv/public/
    as_www php artisan migrate --force
    as_www php artisan db:seed --class=RoleSeeder --force
    as_www php artisan optimize
    exec "$@"   # php-fpm master as root, workers as www-data
fi

as_www php artisan optimize
exec su-exec www-data "$@"
