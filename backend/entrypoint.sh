#!/usr/bin/env sh
set -eu

cd /var/www/html

mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/testing storage/framework/views storage/logs database

if [ ! -f .env ]; then
  cp .env.example .env
fi

if [ ! -f database/database.sqlite ]; then
  touch database/database.sqlite
fi

if ! grep -q '^APP_KEY=base64:' .env; then
  php artisan key:generate --force --no-interaction
fi

if [ ! -f storage/oauth-private.key ] || [ ! -f storage/oauth-public.key ]; then
  php artisan passport:keys --force --no-interaction
  chmod 600 storage/oauth-private.key storage/oauth-public.key || true
fi

if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
  php artisan package:discover --ansi --no-interaction
  php artisan migrate --force --no-interaction
  php artisan db:seed --force --no-interaction
  php artisan app:ensure-passport-client
fi

chown -R www-data:www-data storage database .env || true

exec "$@"
