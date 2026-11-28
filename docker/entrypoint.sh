#!/bin/sh
set -eu

cd /var/www/html

: "${APP_KEY:?APP_KEY must be set before starting the container}"

export PORT="${PORT:-8080}"

mkdir -p \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    storage/app/public \
    storage/app/private/cv \
    bootstrap/cache \
    database

DB_FILE="${DB_DATABASE:-/var/www/html/database/database.sqlite}"
[ -f "$DB_FILE" ] || touch "$DB_FILE"

chown -R www-data:www-data storage bootstrap/cache database

php artisan storage:link --force >/dev/null 2>&1 || true
php artisan migrate --force --no-interaction
php artisan db:seed --force --no-interaction
php artisan model:prune --model="App\\Models\\ContactMessage" --no-interaction
php artisan optimize
php artisan filament:optimize

chown -R www-data:www-data storage bootstrap/cache database

envsubst '${PORT}' < /etc/nginx/templates/default.conf.template > /etc/nginx/http.d/default.conf

exec /usr/bin/supervisord -c /etc/supervisord.conf
