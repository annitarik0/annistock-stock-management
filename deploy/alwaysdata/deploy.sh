#!/usr/bin/env bash
# Redeploy ANNISTOCK to alwaysdata (https://annistock.alwaysdata.net).
# Run from the app folder in Git Bash after pushing to main:
#   bash deploy/alwaysdata/deploy.sh
# Needs the deploy key ~/.ssh/annistock_alwaysdata (already installed on the server).
set -euo pipefail

HOST=annistock@ssh-annistock.alwaysdata.net
KEY=~/.ssh/annistock_alwaysdata

cd "$(dirname "$0")/../.."

# Never leave the asset archive behind, even when a step fails.
trap 'rm -f build.tgz' EXIT

echo "1/3 Building assets"
npm run build >/dev/null
tar czf build.tgz -C public build

echo "2/3 Uploading assets"
scp -q -i "$KEY" build.tgz "$HOST":annistock-app/

echo "3/3 Updating the server"
ssh -i "$KEY" "$HOST" bash -s <<'REMOTE'
set -e
cd ~/annistock-app
git pull -q --ff-only origin main
composer install --no-dev --no-interaction --no-progress --prefer-dist --optimize-autoloader -q
rm -rf public/build && tar xzf build.tgz -C public && rm build.tgz
php artisan migrate --force
php artisan config:cache >/dev/null
php artisan route:cache >/dev/null
php artisan view:cache >/dev/null
echo "Deployed $(git log --oneline -1)"
REMOTE
