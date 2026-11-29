#!/bin/sh
set -e

CRON_FILE=/etc/cron.d/laravel-scheduler

# Laravel scheduler: run every minute as www-data (matches the app container user).
# Output goes to /dev/null: www-data may not open root's /proc/1/fd/*, and that failed redirect stopped
# the job before PHP ever ran (so the 3-hourly Populer refresh never happened). Failures still reach laravel.log.
printf '%s\n' \
  '* * * * * www-data cd /var/www && /usr/local/bin/php artisan schedule:run --no-interaction > /dev/null 2>&1' \
  > "${CRON_FILE}"

chmod 0644 "${CRON_FILE}"

echo "Starting cron for Laravel scheduler (schedule:run every minute)..."

exec cron -f
