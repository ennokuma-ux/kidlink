#!/bin/sh
set -e

PORT="${PORT:-10000}"
# Modules used by public/.htaccess (compression, cache headers). Harmless if already enabled.
a2enmod rewrite headers expires deflate mime >/dev/null 2>&1 || true

sed -ri "s/Listen [0-9]+/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

cd /var/www/html
mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

ln -sfn /var/www/html/storage/app/public /var/www/html/public/storage
php artisan package:discover --ansi || true
php artisan config:cache || true

# Apply pending migrations on every deploy so the schema never lags the code.
# A failed migration stops the container, so Render marks the deploy failed and keeps the previous version live.
if ! php artisan migrate --force; then
    echo "ERROR: php artisan migrate failed; not starting the web server. See DEPLOY.md, Rollback." >&2
    exit 1
fi

exec "$@"