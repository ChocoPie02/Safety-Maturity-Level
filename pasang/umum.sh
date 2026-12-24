# Dipakai skrip lain di folder ini. Folder aplikasi diganti setiap pembaruan; .env, bukti, dan cadangan ada di folder data.
APLIKASI="${APLIKASI:?Isi APLIKASI dengan folder aplikasi, misalnya: export APLIKASI=~/htdocs/domain-anda}"
DATA="${DATA:-$HOME/hse-data}"
PHP="${PHP:-php8.4}"
command -v "$PHP" > /dev/null || PHP=php
export APLIKASI DATA PHP

gagal() { echo "GAGAL: $*" >&2; exit 1; }
# Membaca satu isi .env tanpa menjalankannya.
isi_env() { sed -n "s/^$1=//p" "$DATA/.env" | tail -n 1 | sed -e 's/^"\(.*\)"$/\1/' -e "s/^'\(.*\)'$/\1/"; }
# Kata sandi database dibaca dari berkas sementara, supaya tidak terlihat di daftar proses.
siapkan_mysql() {
    MYCNF="$(mktemp)"; chmod 600 "$MYCNF"; trap 'rm -f "$MYCNF"' EXIT
    printf '[client]\nhost="%s"\nport="%s"\nuser="%s"\npassword="%s"\n' "$(isi_env DB_HOST)" "$(isi_env DB_PORT)" "$(isi_env DB_USERNAME)" "$(isi_env DB_PASSWORD | sed 's/\\/\\\\/g; s/"/\\"/g')" > "$MYCNF"
}
