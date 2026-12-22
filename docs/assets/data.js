// Data contoh untuk kuesioner umum. Semua jawaban dibuat acak oleh kode ini, bukan dari orang sungguhan.
window.MASTER = { nama: 'HSE Insight', site: ['Site Contoh A', 'Site Contoh B', 'Site Contoh C'], departemen: ['Produksi', 'Plant', 'HSE', 'Logistik'] };
window.KUESIONER = {
  training: {
    nama: 'Evaluasi training',
    tanya: [
      { kode: 't1', jenis: 'skala', teks: 'Materi sesuai dengan pekerjaan saya', dasar: 4.1 },
      { kode: 't2', jenis: 'skala', teks: 'Pelatih menjelaskan dengan mudah dipahami', dasar: 4.4 },
      { kode: 't3', jenis: 'skala', teks: 'Waktu pelatihan cukup', dasar: 2.9 },
      { kode: 't4', jenis: 'skala', teks: 'Saya bisa menerapkan materi ini di tempat kerja', dasar: 3.6 },
      { kode: 't5', jenis: 'pilihan', teks: 'Apakah Anda perlu pelatihan lanjutan?', pilihan: ['Ya', 'Tidak'] },
      { kode: 't6', jenis: 'teks', teks: 'Apa yang perlu diperbaiki dari pelatihan ini?' },
    ],
    blok: [
      { jenis: 'angka', q: 'semua', lebar: 2 }, { jenis: 'angka', q: 'jumlah', lebar: 2 }, { jenis: 'terlemah', lebar: 2 },
      { jenis: 'batang', per: 'pertanyaan', lebar: 3 }, { jenis: 'tren', q: 'semua', lebar: 3 },
    ],
  },
  sotj: {
    nama: 'Safety off the job',
    tanya: [
      { kode: 's1', jenis: 'skala', teks: 'Saya memakai sabuk pengaman saat berkendara pribadi', dasar: 4.5 },
      { kode: 's2', jenis: 'skala', teks: 'Saya beristirahat cukup sebelum perjalanan jauh', dasar: 3.2 },
      { kode: 's3', jenis: 'skala', teks: 'Saya memakai alat pelindung saat bekerja di rumah', dasar: 2.6 },
      { kode: 's4', jenis: 'pilihan', teks: 'Kegiatan dengan risiko terbesar di luar kerja', pilihan: ['Berkendara', 'Pekerjaan rumah', 'Olahraga', 'Lainnya'] },
    ],
    blok: [{ jenis: 'angka', q: 'jumlah', lebar: 2 }, { jenis: 'sebaran', q: 's4', lebar: 4 }, { jenis: 'batang', per: 'pertanyaan', lebar: 6 }],
  },
};
{
  let benih = 7;
  const acak = () => { benih = (benih * 16807) % 2147483647; return benih / 2147483647; };
  for (const k of Object.values(KUESIONER)) {
    k.data = Array.from({ length: 132 }, () => {
      const site = Math.floor(acak() ** 1.5 * 3), dep = Math.floor(acak() ** 1.3 * 4), bulan = Math.floor(acak() * 6), j = {};
      for (const q of k.tanya) {
        if (q.jenis === 'skala') j[q.kode] = Math.max(1, Math.min(5, Math.round(q.dasar - site * 0.3 + bulan * 0.08 + (acak() + acak() - 1) * 1.6)));
        if (q.jenis === 'pilihan') j[q.kode] = q.pilihan[Math.floor(acak() ** 1.6 * q.pilihan.length)];
      }
      return { site, dep, bulan, j };
    });
  }
}
