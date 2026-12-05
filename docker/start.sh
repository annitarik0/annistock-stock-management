#!/bin/sh
# Container start on Render: prepare Laravel, migrate, make sure the admin exists, serve.
set -e
cd /app

# The disk is not persistent on Render's free plan: recreate the runtime folders.
mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs

php artisan config:cache
php artisan route:cache
php artisan view:cache

php artisan migrate --force
php artisan storage:link --force >/dev/null 2>&1 || true

# Create the first admin from ADMIN_EMAIL / ADMIN_PASSWORD. The command does
# nothing once any admin exists (so a changed owner email is never re-created),
# and refuses a weak ADMIN_PASSWORD. Remove ADMIN_PASSWORD after the first boot.
if [ -n "$ADMIN_EMAIL" ]; then
    php artisan app:create-admin --no-interaction || true
fi

exec frankenphp run --config /etc/frankenphp/Caddyfile
