// Fungsi bersama: tingkat, gambar jenjang, penyimpanan sementara, dan pengalih layar.
const LEVEL = [
  { nama: 'Dasar', dari: 0, warna: '#DC2626' },
  { nama: 'Reaktif', dari: 50, warna: '#EA580C' },
  { nama: 'Terencana', dari: 70, warna: '#CA8A04' },
  { nama: 'Proaktif', dari: 80, warna: '#2563EB' },
  { nama: 'Resilient', dari: 90, warna: '#16A34A' },
];
const bulat2 = (n) => Math.round((n + Number.EPSILON) * 100) / 100;
const levelDari = (persen) => LEVEL.filter((l) => bulat2(persen) >= l.dari).pop();
const angka = (n, d = 2) => n.toLocaleString('id-ID', { minimumFractionDigits: d, maximumFractionDigits: d });
const aman = (s) => String(s).replace(/[&<>"']/g, (c) => `&#${c.charCodeAt(0)};`);
const $ = (s, el = document) => el.querySelector(s);
const $$ = (s, el = document) => [...el.querySelectorAll(s)];

const simpan = {
  baca(k, bawaan) { try { return JSON.parse(localStorage.getItem('sml-' + k)) ?? bawaan; } catch { return bawaan; } },
  tulis(k, v) { try { localStorage.setItem('sml-' + k, JSON.stringify(v)); } catch { /* penyimpanan ditolak: tetap berjalan */ } },
  hapus(k) { try { localStorage.removeItem('sml-' + k); } catch { /* idem */ } },
};

// Lima anak tangga kecil; anak tangga ke-n terisi.
const tangga = (n) => `<svg class="tangga" viewBox="0 0 40 26" aria-hidden="true">${[1, 2, 3, 4, 5]
  .map((i) => `<rect x="${(i - 1) * 8}" y="${26 - i * 5}" width="7" height="${i * 5}" class="${i <= n ? 'isi' : ''}"/>`).join('')}</svg>`;

const chip = (l) => `<span class="chip"><i style="background:${l.warna}"></i>${l.nama}</span>`;

const LAYAR = {}; // layar menurut alamat
const BAGIAN = {}; // isi tab yang dipakai di dalam halaman kuesioner
