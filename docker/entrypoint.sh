#!/usr/bin/env sh
set -eu

mkdir -p \
  storage/app/data \
  storage/app/private/invoices \
  storage/app/private/oauth \
  storage/app/backups \
  storage/framework/cache/data \
  storage/framework/sessions \
  storage/framework/views \
  storage/logs \
  bootstrap/cache

if [ ! -f "${DB_DATABASE:-/var/www/html/storage/app/data/invoice.sqlite}" ]; then
  mkdir -p "$(dirname "${DB_DATABASE:-/var/www/html/storage/app/data/invoice.sqlite}")"
  touch "${DB_DATABASE:-/var/www/html/storage/app/data/invoice.sqlite}"
fi

php artisan config:clear --no-interaction || true

if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
  php artisan migrate --force --no-interaction
fi

exec "$@"
