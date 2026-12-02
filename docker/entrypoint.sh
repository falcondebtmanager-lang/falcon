#!/bin/sh
set -e
cd /var/www/html
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Worker / cron services pass their own command (see render.yaml dockerCommand).
if [ "$#" -gt 0 ]; then
  exec "$@"
fi

# Default: web service. Run migrations, then nginx + php-fpm.
php artisan migrate --force
if [ "${SEED_DEMO_DATA:-false}" = "true" ]; then
  php artisan db:seed --force
fi
exec /usr/bin/supervisord -c /etc/supervisord.conf
