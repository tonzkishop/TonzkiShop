#!/bin/sh
# Container start: bind Apache to Render's $PORT, prepare Laravel, then serve.
set -e

PORT="${PORT:-10000}"
sed -i "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]*>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Render provides the public URL; use it unless APP_URL was set explicitly
export APP_URL="${APP_URL:-$RENDER_EXTERNAL_URL}"

php artisan storage:link --force
php artisan migrate --force
php artisan app:seed-if-empty

php artisan config:cache
php artisan route:cache
php artisan view:cache

# Commands above ran as root; hand the writable dirs back to Apache's user
chown -R www-data:www-data storage bootstrap/cache

exec apache2-foreground
