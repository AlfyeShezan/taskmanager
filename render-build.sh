#!/usr/bin/env bash
# Exit on error
set -o errexit

echo "==> Installing Composer Dependencies..."
composer install --no-dev --optimize-autoloader

echo "==> Installing NPM Dependencies & Building Vue Assets..."
npm install
npm run build

echo "==> Caching Laravel Configurations & Routes..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "==> Running Database Migrations..."
php artisan migrate --force

echo "==> Build Process Completed Successfully!"
