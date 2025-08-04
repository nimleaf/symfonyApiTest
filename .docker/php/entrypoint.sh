#!/bin/sh
set -e

echo "[INFO] Running migrations..."
php bin/console doctrine:migrations:migrate --no-interaction

# Clear cache manually, just to be safe
rm -rf /app/var/cache/* /app/var/log/* || true
mkdir -p /app/var/cache /app/var/log
chown -R www-data:www-data /app/var

exec "$@"
