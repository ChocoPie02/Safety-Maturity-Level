# HSE Insight

Aplikasi kuesioner HSE, dengan Safety Maturity Level sebagai modul pertama. Dibuat dengan Laravel 13, Filament 5, dan PHP 8.4.

Semua data di repositori ini karangan. Jangan pernah memasukkan daftar karyawan, jawaban responden, kata sandi, atau alamat server ke sini.

## Mencoba di Codespaces

1. Pilih **Code > Codespaces > Create codespace**.
2. Tunggu sampai pemasangan selesai. Email dan kata sandi akun contoh tampil di terminal.
3. Buka port 8000 dari tab **Ports**, lalu login. Biarkan port itu privat, dan buka di tab browser biasa, bukan di pratinjau dalam editor.

Setelah ada versi baru, jalankan `git pull && bash .devcontainer/jalankan.sh`. Paket, tampilan, dan tabelnya disesuaikan otomatis, dan kata sandi akun contoh diganti.

Jika halamannya kosong atau tidak terbuka, jalankan `bash .devcontainer/jalankan.sh` di terminal.

Untuk mengganti kata sandi akun contoh: `php artisan contoh:pasang`.

## Menjalankan uji

| Perintah | Isi |
| --- | --- |
| `composer gaya` | Gaya kode |
| `composer analisis` | Analisis kode |
| `php artisan test` | Uji fungsi, memakai database MySQL `hse_uji` |
| `UJI_SANDI=... npm run uji-layar` | Uji layar ukuran HP dan laptop, setelah `php artisan contoh:pasang --sandi=...` |

Semuanya juga berjalan di GitHub Actions setiap ada perubahan.

## Panduan

[Admin](panduan/admin.md), [assessor](panduan/assessor.md), [responden](panduan/responden.md), [pemasangan di CloudPanel](panduan/pemasangan-cloudpanel.md), dan [pemeliharaan](panduan/pemeliharaan.md).

## Contoh tampilan

Folder `docs/` berisi contoh tampilan yang bisa diklik dan dibuka lewat GitHub Pages. Isinya terpisah dari aplikasi.

Huruf Barlow memakai lisensi SIL Open Font License (`public/huruf/LICENSE.txt`).
