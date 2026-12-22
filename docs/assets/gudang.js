// Penyimpanan contoh di browser ini: kuesioner, link, dan jawaban. Di aplikasi jadi, semuanya ada di server.
const JENIS_TANYA = { skala: 'Skala 1-5', pilihan: 'Pilihan', teks: 'Teks bebas' };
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
  sampling: (id) => simpan.baca('samp-' + id, SAMPLING_AWAL[id] ?? null),
  tulisSampling(id, s) { simpan.tulis('samp-' + id, s); },
  hadir: (id) => simpan.baca('hadir-' + id, []),
  catatHadir(id, h) { simpan.tulis('hadir-' + id, [...simpan.baca('hadir-' + id, []), h]); },
  token: () => Array.from(crypto.getRandomValues(new Uint8Array(10)), (n) => 'abcdefghjkmnpqrstuvwxyz23456789'[n % 31]).join(''),
};
const sesi = {
  masuk: () => { try { return sessionStorage.getItem('hse-masuk') === '1'; } catch { return !!sesi.ingat; } },
  atur(v) { sesi.ingat = v; try { v ? sessionStorage.setItem('hse-masuk', '1') : sessionStorage.removeItem('hse-masuk'); } catch { /* cukup diingat di halaman ini */ } },
};
