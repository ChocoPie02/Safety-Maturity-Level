#!/bin/bash
# Mencoba cadangan tanpa mengubah aplikasi: bash pulihkan.sh <folder cadangan> --coba <database kosong lain>
# Memulihkan sungguhan:                     bash pulihkan.sh <folder cadangan>
set -euo pipefail
umask 077
source "$(dirname "$0")/umum.sh"
dari="$(cd "${1:?Tulis folder cadangannya}" && pwd)"
(cd "$dari" && sha256sum -c --quiet periksa.sha256) || gagal "Berkas cadangan rusak."
siapkan_mysql
utama="$(isi_env DB_DATABASE)"
sql() { mysql --defaults-extra-file="$MYCNF" -N "$@"; }

if [ "${2:-}" = --coba ]; then
    coba="${3:?Tulis nama database untuk mencoba}"
    [ "$coba" != "$utama" ] || gagal "Untuk mencoba, pakai database lain."
    [ "$(sql -e "select count(*) from information_schema.tables where table_schema = database()" "$coba")" = 0 ] || gagal "Database $coba tidak kosong."
    gzip -dc "$dari/database.sql.gz" | sql "$coba"
    for t in users bolt_responses assessment_scores period_results; do echo "$t: $(sql -e "select count(*) from $t" "$coba") baris"; done
    echo "Berkas bukti: $(tar -tzf "$dari/berkas.tar.gz" | grep -vc '/$' || true)"
    echo "Cadangan bisa dipulihkan. Database $coba boleh dihapus."
    exit 0
fi

echo "Semua data sekarang diganti dengan cadangan $(basename "$dari"). Keadaan sekarang dicadangkan dahulu."
read -r -p 'Ketik PULIHKAN untuk melanjutkan: ' jawab
[ "$jawab" = PULIHKAN ] || gagal "Dibatalkan."
"$PHP" "$APLIKASI/artisan" down || true
bash "$(dirname "$0")/cadangkan.sh"
# Tabel dari versi yang lebih baru juga harus hilang, supaya cocok dengan cadangannya.
{ echo 'SET FOREIGN_KEY_CHECKS=0;'; sql -e "select concat('DROP TABLE \`', table_name, '\`;') from information_schema.tables where table_schema = database() and table_type = 'BASE TABLE'" "$utama"; } | sql "$utama"
gzip -dc "$dari/database.sql.gz" | sql "$utama"
baru="$DATA/storage/app.baru"
rm -rf "$baru" && mkdir -p "$baru"
tar -xzf "$dari/berkas.tar.gz" -C "$baru"
mv "$DATA/storage/app" "$DATA/storage/app.sebelum-$(date +%Y%m%d-%H%M%S)"
mv "$baru/app" "$DATA/storage/app" && rmdir "$baru"
"$PHP" "$APLIKASI/artisan" up
echo "Data sudah dipulihkan dari versi $(cat "$dari/VERSI" 2> /dev/null || echo 'tidak tercatat'). Aplikasi yang terpasang: $(cat "$APLIKASI/VERSI")."
