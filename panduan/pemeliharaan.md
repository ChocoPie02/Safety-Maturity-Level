# Panduan pemeliharaan

Jalankan `export APLIKASI=/home/hse/htdocs/domain-anda` dahulu di setiap sesi SSH.

| Keperluan | Caranya |
| --- | --- |
| Memperbarui | Unggah paket baru dan berkas `.sha256`-nya, lalu `bash $APLIKASI/pasang/pasang.sh <paket>` |
| Mencadangkan | `bash $APLIKASI/pasang/cadangkan.sh` |
| Mencoba cadangan | `bash $APLIKASI/pasang/pulihkan.sh <folder> --coba <database kosong>` |
| Memulihkan | `bash $APLIKASI/pasang/pulihkan.sh <folder>` |
| Lupa kata sandi super admin | `php8.4 artisan akun:pusat <email> "<nama>"` dari folder aplikasi |
| Memeriksa server | `php8.4 artisan aplikasi:periksa` |
| Membaca kesalahan | Berkas terbaru di `~/hse-data/storage/logs` |

Pembaruan selalu mencadangkan data dahulu. Jika gagal, versi lama dikembalikan otomatis dan aplikasi tetap ditutup sampai cadangan terakhir dipulihkan.

Yang tidak boleh hilang ada di `~/hse-data`: `.env`, `storage` yang berisi bukti, dan `cadangan`. Isi `APP_KEY` tidak boleh diganti.

## Membuat versi baru

1. Pastikan semua uji di GitHub Actions berwarna hijau.
2. Buat tanda versi, misalnya `git tag v1.0.1 && git push origin v1.0.1`.
3. Paketnya muncul di halaman **Releases** setelah beberapa menit.

## Setiap bulan

- Lihat hasil `composer audit` dan `npm audit`, lalu buat versi baru jika ada perbaikan.
- Coba pulihkan satu cadangan ke database kosong.
- Nonaktifkan akun orang yang sudah pindah atau berhenti.

## Yang sudah diketahui

`openspout` 4 punya celah: berkas Excel yang sengaja dirusak bisa menghabiskan memori saat dibaca. Filament belum mendukung versi yang sudah diperbaiki. Hanya admin yang bisa mengunggah Excel, jadi cukup unggah berkas buatan tim sendiri sampai pembaruannya tersedia.
