# Pemasangan di CloudPanel

Jangan memulai sebelum pemilik aplikasi memberi izin. Kata sandi hanya diisi di server, tidak pernah di GitHub atau di percakapan.

Contoh di bawah memakai pengguna situs `hse` dan domain `domain-anda`. Ganti dengan milik Anda.

## 1. Menyiapkan situs

1. **Add Site**, lalu **Create a PHP Site**. Pilih **Laravel 13** dan PHP 8.4.
2. Di **Settings**, ubah **Root Directory** menjadi `domain-anda/public`.
3. Di bagian PHP, isi `upload_max_filesize` 25M, `post_max_size` 30M, dan `memory_limit` 256M. Dokumen dibatasi 20 MB oleh aplikasi.
4. Di **Vhost**, pastikan `client_max_body_size` paling sedikit 30M.
5. Di **SSL/TLS**, pasang sertifikat Let's Encrypt.
6. Di **Databases**, buat database dan penggunanya.

## 2. Memasang aplikasi

1. Unduh `hse-insight-vX.Y.Z.tar.gz` dan berkas `.sha256`-nya dari halaman **Releases** di GitHub.
2. Unggah keduanya, dan folder `pasang` dari repositori, ke `/home/hse/unggahan`.
3. Login SSH sebagai pengguna situs, bukan root, lalu jalankan:

```bash
export APLIKASI=/home/hse/htdocs/domain-anda
cd ~/unggahan && bash pasang/pasang.sh hse-insight-vX.Y.Z.tar.gz
nano ~/hse-data/.env        # isi APP_URL, DB_DATABASE, DB_USERNAME, DB_PASSWORD
bash pasang/pasang.sh hse-insight-vX.Y.Z.tar.gz
cd $APLIKASI && php8.4 artisan akun:pusat email@anda "Nama Anda"
php8.4 artisan aplikasi:periksa
```

Semua baris harus bertanda **baik**. Folder bawaan CloudPanel dipindahkan ke `domain-anda.lama`.

## 3. Cadangan

1. Di **Cron Jobs**, tambahkan satu tugas harian, misalnya pukul 01.00:

```bash
APLIKASI=/home/hse/htdocs/domain-anda bash /home/hse/htdocs/domain-anda/pasang/cadangkan.sh >> /home/hse/hse-data/cadangan/catatan.log 2>&1
```

2. Nyalakan **Remote Backups** di CloudPanel, supaya ada salinan di luar server. Folder `hse-data` ikut dicadangkan karena ada di folder rumah pengguna situs.
3. Coba pulihkan ke database kosong lain sebelum aplikasi dipakai:

```bash
bash $APLIKASI/pasang/pulihkan.sh ~/hse-data/cadangan/<tanggal> --coba <database_kosong>
```

Aplikasi ini belum memerlukan antrean atau penjadwal, jadi hanya tugas cadangan yang perlu dibuat.

## 4. Uji cepat

- [ ] Login, lalu keluar.
- [ ] Buat kuesioner percobaan, isi dari HP, dan periksa jawabannya.
- [ ] Buat periode percobaan, unggah satu foto dan satu dokumen berukuran sekitar 15 MB.
- [ ] Unduh PDF dan Excel.
- [ ] Buka `https://domain-anda/.env`. Hasilnya harus tidak ditemukan.
- [ ] Jalankan `cadangkan.sh` dan lihat hasilnya.

Cara paling bersih untuk menghapus data percobaan adalah mencadangkan sebelum uji cepat, lalu memulihkan cadangan itu.
