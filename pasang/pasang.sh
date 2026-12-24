#!/bin/bash
# Memasang atau memperbarui aplikasi: bash pasang.sh hse-insight-v1.0.0.tar.gz
set -euo pipefail
source "$(dirname "$0")/umum.sh"
paket="$(realpath "${1:?Tulis berkas paketnya}")"
[ -f "$paket.sha256" ] || gagal "Berkas $paket.sha256 tidak ada."
(cd "$(dirname "$paket")" && sha256sum -c --quiet "$(basename "$paket").sha256") || gagal "Paket rusak. Unduh lagi."
"$PHP" -r 'exit(PHP_VERSION_ID >= 80400 ? 0 : 1);' || gagal "Perlu PHP 8.4 atau lebih baru. Isi PHP dengan perintahnya, misalnya: export PHP=php8.4"
for x in ctype curl dom fileinfo gd intl mbstring openssl pdo_mysql tokenizer xml zip; do "$PHP" -m | grep -qi "^$x$" || gagal "Ekstensi PHP $x belum terpasang."; done

baru="$APLIKASI.baru"; lama="$APLIKASI.lama"
rm -rf "$baru" && mkdir -p "$baru"
tar -xzf "$paket" -C "$baru" --strip-components=1
mkdir -p "$DATA"/cadangan "$DATA"/storage/{app/private,app/public,framework/cache/data,framework/sessions,framework/views,logs}
chmod 700 "$DATA" "$DATA/cadangan"
if [ ! -f "$DATA/.env" ]; then
    (umask 077; cp "$baru/pasang/env.contoh" "$DATA/.env")
    kunci="$("$PHP" -r 'echo "base64:".base64_encode(random_bytes(32));')"
    sed -i "s|^APP_KEY=.*|APP_KEY=$kunci|" "$DATA/.env"
    rm -rf "$baru"
    echo "Pengaturan dibuat di $DATA/.env. Isi domain dan databasenya, lalu jalankan perintah ini sekali lagi."
    exit 0
fi
[ "$(isi_env APP_ENV)" = production ] && [ "$(isi_env APP_DEBUG)" = false ] || gagal "Di $DATA/.env, APP_ENV harus production dan APP_DEBUG harus false."
siapkan_mysql
mysql --defaults-extra-file="$MYCNF" -e 'select 1' "$(isi_env DB_DATABASE)" > /dev/null || gagal "Database tidak bisa dibuka. Periksa isian DB_ di $DATA/.env."
ln -s "$DATA/.env" "$baru/.env"
ln -s "$DATA/storage" "$baru/storage"

pembaruan=
if [ -f "$APLIKASI/VERSI" ]; then
    pembaruan=1
    "$PHP" "$APLIKASI/artisan" down --retry=60 || true
    bash "$baru/pasang/cadangkan.sh"
fi
kembalikan() {
    echo "Pemasangan gagal." >&2
    if [ -n "$pembaruan" ]; then
        rm -rf "$APLIKASI.gagal"; mv "$APLIKASI" "$APLIKASI.gagal"; mv "$lama" "$APLIKASI"
        echo "Versi lama sudah dikembalikan, tetapi aplikasi masih ditutup karena tabelnya mungkin sudah berubah." >&2
        echo "Pulihkan cadangan terbaru dengan $APLIKASI/pasang/pulihkan.sh, lalu aplikasi terbuka lagi." >&2
    fi
}
rm -rf "$lama"
[ ! -e "$APLIKASI" ] || mv "$APLIKASI" "$lama"
mv "$baru" "$APLIKASI"
trap 'kembalikan; rm -f "$MYCNF"' ERR
cd "$APLIKASI"
"$PHP" artisan migrate --force
"$PHP" artisan db:seed --force
"$PHP" artisan storage:link --force
"$PHP" artisan optimize
"$PHP" artisan filament:cache-components
"$PHP" artisan up
trap 'rm -f "$MYCNF"' ERR
echo "Versi $(cat VERSI) terpasang.${pembaruan:+ Folder versi sebelumnya ada di $lama.}"
"$PHP" artisan aplikasi:periksa || true
