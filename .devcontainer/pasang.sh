#!/bin/bash
# Menyiapkan aplikasi saat Codespaces dibuat.
set -euo pipefail
cd "$(dirname "$0")/.."

[ -f .env ] || cp .env.example .env
composer install --no-interaction --prefer-dist
grep -q '^APP_KEY=base64' .env || php artisan key:generate
npm ci --ignore-scripts
npm run build
php artisan storage:link --force
php artisan migrate --force
php artisan contoh:pasang | tee /tmp/akun-contoh.txt
git rev-parse HEAD > storage/.terpasang 2>/dev/null || true
