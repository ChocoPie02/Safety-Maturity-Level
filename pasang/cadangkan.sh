#!/bin/bash
# Mencadangkan database, bukti, dan logo. Cadangan yang lebih tua dari 14 hari dihapus.
set -euo pipefail
umask 077
source "$(dirname "$0")/umum.sh"
[ -f "$DATA/.env" ] || gagal "$DATA/.env tidak ada."
tujuan="$DATA/cadangan/$(date +%Y%m%d-%H%M%S)"
mkdir -p "$tujuan.sebagian"
siapkan_mysql
mysqldump --defaults-extra-file="$MYCNF" --single-transaction --no-tablespaces --set-gtid-purged=OFF --routines --triggers "$(isi_env DB_DATABASE)" | gzip > "$tujuan.sebagian/database.sql.gz"
gzip -dc "$tujuan.sebagian/database.sql.gz" | tail -n 1 | grep -q 'Dump completed' || gagal "Cadangan database tidak lengkap."
tar -czf "$tujuan.sebagian/berkas.tar.gz" -C "$DATA/storage" app
cp "$DATA/.env" "$tujuan.sebagian/env"
cat "$APLIKASI/VERSI" > "$tujuan.sebagian/VERSI" 2> /dev/null || true
(cd "$tujuan.sebagian" && sha256sum database.sql.gz berkas.tar.gz > periksa.sha256)
mv "$tujuan.sebagian" "$tujuan"
# Hanya menghapus setelah cadangan baru lengkap.
find "$DATA/cadangan" -mindepth 1 -maxdepth 1 -type d -name '20*' -mtime +14 -exec rm -rf {} +
echo "Cadangan siap: $tujuan"
