// Penyimpanan contoh di browser ini: kuesioner, link, dan jawaban. Di aplikasi jadi, semuanya ada di server.
const JENIS_TANYA = { skala: 'Skala 1-5', pilihan: 'Pilihan', teks: 'Teks bebas' };
// Data umum yang boleh ditanyakan. Tiap kuesioner memilih sendiri di Builder.
const DATA_UMUM = [
  ['kelamin', 'Jenis kelamin', ['Laki-laki', 'Perempuan']],
  ['pendidikan', 'Pendidikan terakhir', ['SD', 'SMP', 'SMA/SMK', 'D1-D3', 'S1/D4', 'S2 ke atas']],
  ['masa', 'Masa kerja', ['Kurang dari 1 tahun', '1-3 tahun', '3-5 tahun', '5-10 tahun', 'Lebih dari 10 tahun']],
  ['usia', 'Usia', ['Di bawah 21', '21-25', '26-30', '31-35', '36-40', '41-50', 'Di atas 50']],
];
const master = () => simpan.baca('master', MASTER);
const gudang = {
  semua: () => ({ sml: { nama: 'Safety Maturity Level', khusus: true }, ...KUESIONER, ...simpan.baca('kues', {}) }),
  ambil(id) {
    const q = Object.hasOwn(this.semua(), id) ? this.semua()[id] : null;
    return q && structuredClone({ blok: [], ...q, tanya: q.khusus ? SML_KS.map((x) => ({ jenis: 'skala', ...x })) : q.tanya });
  },
  tulis(id, q) { simpan.tulis('kues', { ...simpan.baca('kues', {}), [id]: { nama: q.nama, tanya: q.tanya, blok: q.blok } }); },
  data: (id) => [...(JAWABAN[id] || []), ...simpan.baca('kirim-' + id, [])],
  terima(id, r) { simpan.tulis('kirim-' + id, [...simpan.baca('kirim-' + id, []), r]); },
  link: () => simpan.baca('link', LINK_AWAL),
  tulisLink(l) { simpan.tulis('link', l); },
  setelan: (id) => ({ kenal: 'tanpa', umum: [], jabatan: false, target: false, kelompok: [], ...simpan.baca('setel-' + id, SETELAN_AWAL[id] ?? {}) }),
  tulisSetelan(id, s) { simpan.tulis('setel-' + id, s); },
  hadir: (id) => simpan.baca('hadir-' + id, []),
  catatHadir(id, h) { simpan.tulis('hadir-' + id, [...simpan.baca('hadir-' + id, []), h]); },
  token: () => Array.from(crypto.getRandomValues(new Uint8Array(10)), (n) => 'abcdefghjkmnpqrstuvwxyz23456789'[n % 31]).join(''),
};
const sesi = {
  masuk: () => { try { return sessionStorage.getItem('hse-masuk') === '1'; } catch { return !!sesi.ingat; } },
  atur(v) { sesi.ingat = v; try { v ? sessionStorage.setItem('hse-masuk', '1') : sessionStorage.removeItem('hse-masuk'); } catch { /* cukup diingat di halaman ini */ } },
};
