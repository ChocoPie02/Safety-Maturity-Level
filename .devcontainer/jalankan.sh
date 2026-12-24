#!/bin/bash
# Menyalakan aplikasi di port 8000. Aman dijalankan kapan saja, juga jika aplikasi sudah menyala.
cd "$(dirname "$0")/.." || exit 1
catatan=/tmp/aplikasi.log
versi="$(git rev-parse HEAD 2>/dev/null)"

menyala() { curl -sf -o /dev/null --max-time 10 http://127.0.0.1:8000/masuk; }

# Setelah git pull, paket, tampilan, dan tabel harus disesuaikan dahulu.
if [ ! -f vendor/autoload.php ] || [ ! -f public/build/manifest.json ] || ! grep -qs '^APP_KEY=base64' .env \
    || [ "$versi" != "$(cat storage/.terpasang 2>/dev/null)" ]; then
    echo 'Menyesuaikan aplikasi dengan versi terbaru, tunggu beberapa menit...'
    bash .devcontainer/pasang.sh || { echo 'Pemasangan gagal. Kirim tulisan di atas ini ke Claude.'; exit 1; }
    # Yang masih menyala memakai cara kerja versi lama.
    pkill -f '[S] 0.0.0.0:8000' 2>/dev/null && sleep 1
fi

if ! menyala; then
    echo 'Menyalakan aplikasi...'
    pkill -f '[S] 0.0.0.0:8000' 2>/dev/null && sleep 1
    PHP_CLI_SERVER_WORKERS=4 nohup setsid php artisan serve --host=0.0.0.0 --port=8000 --no-reload > "$catatan" 2>&1 < /dev/null &
    for _ in $(seq 30); do menyala && break; sleep 1; done
fi

if menyala; then
    echo 'Aplikasi menyala di port 8000. Buka tab Ports, lalu klik ikon bola dunia di baris 8000.'
    cat /tmp/akun-contoh.txt 2>/dev/null || echo 'Untuk mendapat akun contoh, jalankan: php artisan contoh:pasang'
else
    echo 'Aplikasi belum bisa menyala. Kirim tulisan di bawah ini ke Claude:'
    tail -n 20 "$catatan" 2>/dev/null
    grep -h 'ERROR' storage/logs/laravel.log 2>/dev/null | tail -n 3 | cut -c1-400
    exit 1
fi
