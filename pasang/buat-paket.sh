#!/bin/bash
# Membuat paket siap pasang dari versi yang sedang terbuka: bash pasang/buat-paket.sh v1.0.0 [folder hasil]
set -euo pipefail
cd "$(dirname "$0")/.."
versi="${1:?Tulis versinya, misalnya v1.0.0}"
hasil="$(mkdir -p "${2:-.}" && cd "${2:-.}" && pwd)"
kerja="$(mktemp -d)"
trap 'rm -rf "$kerja"' EXIT

mkdir "$kerja/aplikasi"
# Hanya berkas yang tercatat di git, jadi .env dan berkas lokal tidak pernah ikut.
git archive HEAD | tar -x -C "$kerja/aplikasi"
cd "$kerja/aplikasi"
composer install --no-dev --no-interaction --no-progress --prefer-dist --classmap-authoritative
npm ci --ignore-scripts --no-audit --no-fund
npm run build
rm -rf node_modules tests docs panduan storage .devcontainer .github phpunit.xml phpstan.neon playwright.config.js server.php bootstrap/cache/*.php
echo "$versi" > VERSI
tar -czf "$hasil/hse-insight-$versi.tar.gz" -C "$kerja" aplikasi
cd "$hasil" && sha256sum "hse-insight-$versi.tar.gz" > "hse-insight-$versi.tar.gz.sha256"
echo "Paket siap: $hasil/hse-insight-$versi.tar.gz"
