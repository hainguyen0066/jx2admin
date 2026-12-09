#!/usr/bin/env bash
set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$APP_DIR"

echo "==> [1/6] Pulling latest code from origin/main..."
git pull --ff-only origin main

echo "==> [2/6] Installing PHP dependencies..."
COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --optimize-autoloader --no-interaction

echo "==> [3/6] Building Vite frontend assets..."
npm install --no-audit --no-fund
npm run build

echo "==> [4/6] Running database migrations..."
php artisan migrate --force

echo "==> [5/6] Rebuilding Laravel caches..."
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan queue:restart || true

echo "==> [6/6] Fixing storage & cache permissions..."
chown -R www:www storage bootstrap/cache 2>/dev/null || true
chmod -R 775 storage bootstrap/cache

echo "==> Deploy jx2admin completed!"
