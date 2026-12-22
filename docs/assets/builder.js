// Dashboard builder untuk satu kuesioner: blok siap pakai, bukan kanvas bebas. Susunan tersimpan di browser ini.
{
  const JENIS = {
    angka: ['Angka', 'Rata-rata atau jumlah jawaban'],
    batang: ['Batang', 'Bandingkan pertanyaan, site, atau departemen'],
    sebaran: ['Sebaran', 'Jumlah tiap pilihan jawaban'],
    tren: ['Tren', 'Perubahan per bulan'],
    terlemah: ['Terlemah', 'Tiga pertanyaan bernilai terendah'],
    tabel: ['Tabel', 'Ringkasan per site atau departemen'],
    teks: ['Teks', 'Catatan untuk pembaca'],
  };
  const LEBAR = { 2: 'Sepertiga', 3: 'Setengah', 4: 'Dua pertiga', 6: 'Penuh' };
  const MIN = 5;
  let el, mod, kues, semua, pilih = null, sunting = true, f = { site: '', dep: '' }, blok, geser = null, kabari;
  const K = () => kues;
  const M = master;
  const skala = () => K().tanya.filter((q) => q.jenis === 'skala');
  const cari = (k) => K().tanya.find((q) => q.kode === k);
  const data = () => semua.filter((r) => (f.site === '' || r.site === +f.site) && (f.dep === '' || r.dep === +f.dep));
  const rata = (d, q) => {
    const v = d.flatMap((r) => (!q || q === 'semua' ? skala().map((x) => r.j[x.kode]) : [r.j[q]])).filter((x) => x !== undefined);
    return v.length ? v.reduce((a, b) => a + b, 0) / v.length : null;
  };
  const muat = () => { kues = gudang.ambil(mod); semua = gudang.data(mod); blok = kues.blok; pilih = null; };
  const catat = () => { gudang.tulis(mod, kues); kabari?.(); };
  const namaQ = (q) => (!q || q === 'semua' ? 'Semua pertanyaan skala' : q === 'jumlah' ? 'Jumlah jawaban' : cari(q)?.teks ?? 'Pertanyaan sudah dihapus');

  const judul = (b) => b.judul || ({
    angka: b.q === 'jumlah' ? 'Jumlah jawaban' : b.q === 'semua' ? 'Nilai rata-rata' : namaQ(b.q),
    batang: b.per === 'pertanyaan' ? 'Nilai per pertanyaan' : `Nilai per ${b.per}`,
    sebaran: b.q ? namaQ(b.q) : '', tren: 'Tren nilai per bulan', terlemah: 'Perlu perhatian', tabel: `Ringkasan per ${b.per}`, teks: 'Catatan',
  })[b.jenis];
  const garis = (nama, v, maks, tulisan) => `<div class="bg"><span>${aman(nama)}</span>${v === null ? '<em>Kurang dari 5 jawaban</em>' : `<span class="jalur"><i style="width:${(v / maks) * 100}%"></i></span><b>${tulisan}</b>`}</div>`;
  const kelompok = (d, per) => M()[per === 'site' ? 'site' : 'departemen'].map((nama, i) => {
    const g = d.filter((r) => r[per === 'site' ? 'site' : 'dep'] === i);
    return { nama, n: g.length, v: g.length < MIN ? null : rata(g, 'semua') };
  }).filter((x) => x.n);

  const angka1 = (v) => (v === null ? '-' : angka(v, 1));
  // Alasan sebuah blok belum bisa ditampilkan, atau null jika bisa.
  const halangan = (b, d) => {
    if (b.jenis === 'teks') return null;
    if (b.q && !['semua', 'jumlah'].includes(b.q) && !cari(b.q)) return 'Pertanyaan sumbernya sudah dihapus. Pilih sumber lain lewat Atur.';
    if (b.jenis === 'sebaran' && !b.q) return 'Belum ada pertanyaan skala atau pilihan di kuesioner ini.';
    if (b.q !== 'jumlah' && b.jenis !== 'sebaran' && !skala().length) return 'Blok ini perlu pertanyaan skala, dan kuesioner ini belum punya.';
    return d.length < MIN ? 'Kurang dari 5 jawaban, jadi hasilnya tidak ditampilkan.' : null;
  };

  const isi = {
    angka: (b, d) => (b.q === 'jumlah' ? `<p class="besar">${d.length}</p><p class="kecil">jawaban masuk</p>` : `<p class="besar">${rata(d, b.q) === null ? '-' : angka(rata(d, b.q), 2)}</p><p class="kecil">dari 5, ${d.length} jawaban</p>`),
    batang: (b, d) => (b.per === 'pertanyaan' ? skala().map((q) => ({ nama: q.teks, v: rata(d, q.kode) })) : kelompok(d, b.per)).map((x) => garis(x.nama, x.v, 5, x.v && angka(x.v, 1))).join(''),
    sebaran: (b, d) => { const q = cari(b.q), o = q.jenis === 'skala' ? [1, 2, 3, 4, 5] : q.pilihan;
      return o.map((x) => { const n = d.filter((r) => r.j[q.kode] === x).length; return garis(q.jenis === 'skala' ? `Skor ${x}` : x, n, d.length, String(n)); }).join(''); },
    tren: (b, d) => {
      const t = BULAN.map((nama, i) => { const g = d.filter((r) => r.bulan === i); return { nama, v: g.length < MIN ? null : rata(g, b.q) }; });
      const x = (i) => 24 + i * 62, y = (v) => 128 - (v - 1) * 26, ada = t.map((p, i) => ({ ...p, i })).filter((p) => p.v !== null);
      if (ada.length < 2) return '<p class="kecil">Tren muncul jika setidaknya dua bulan punya 5 jawaban atau lebih.</p>';
      return `<svg class="tren" viewBox="0 0 360 158" role="img" aria-label="${ada.map((p) => `${p.nama} ${angka(p.v, 1)}`).join(', ')}">
        ${[1, 3, 5].map((v) => `<line x1="14" x2="350" y1="${y(v)}" y2="${y(v)}"/><text x="0" y="${y(v) + 4}">${v}</text>`).join('')}
        <polyline points="${ada.map((p) => `${x(p.i)},${y(p.v)}`).join(' ')}"/>
        ${ada.map((p) => `<circle cx="${x(p.i)}" cy="${y(p.v)}" r="5"/><text x="${x(p.i)}" y="${y(p.v) - 11}" text-anchor="middle" class="n">${angka(p.v, 1)}</text>`).join('')}
        ${BULAN.map((n, i) => `<text x="${x(i)}" y="152" text-anchor="middle">${n}</text>`).join('')}</svg>`;
    },
    terlemah: (b, d) => `<ol class="lemah">${skala().map((q) => ({ q, v: rata(d, q.kode) })).filter((x) => x.v !== null).sort((a, c) => a.v - c.v).slice(0, 3).map((x) => `<li><span>${aman(x.q.teks)}</span><b>${angka(x.v, 1)}</b></li>`).join('')}</ol>`,
    tabel: (b, d) => `<table class="ringkas"><thead><tr><th>${b.per === 'site' ? 'Site' : 'Departemen'}</th><th>Jawaban</th><th>Nilai</th></tr></thead><tbody>${kelompok(d, b.per).map((x) => `<tr><td>${aman(x.nama)}</td><td>${x.v === null ? 'Kurang dari 5' : x.n}</td><td>${angka1(x.v)}</td></tr>`).join('')}</tbody></table>`,
    teks: (b) => `<p class="bebas">${aman(b.isi || 'Tulis catatan lewat pengaturan blok.')}</p>`,
  };

  const opsi = (o, v) => o.map(([k, t]) => `<option value="${aman(k)}"${String(v) === String(k) ? ' selected' : ''}>${aman(t)}</option>`).join('');
  const setelan = () => {
    const b = blok[pilih];
    if (!b) return `<h2>Tambah blok</h2><ul class="palet">${Object.entries(JENIS).map(([k, [n, t]]) => `<li><button type="button" data-tambah="${k}"><strong>${n}</strong><span>${t}</span></button></li>`).join('')}</ul>`;
    const qs = b.jenis === 'angka' ? [['semua', 'Semua pertanyaan skala'], ['jumlah', 'Jumlah jawaban'], ...skala().map((q) => [q.kode, q.teks])]
      : b.jenis === 'tren' ? [['semua', 'Semua pertanyaan skala'], ...skala().map((q) => [q.kode, q.teks])]
        : b.jenis === 'sebaran' ? K().tanya.filter((q) => q.jenis !== 'teks').map((q) => [q.kode, q.teks]) : null;
    const per = b.jenis === 'batang' ? ['pertanyaan', 'site', 'departemen'] : b.jenis === 'tabel' ? ['site', 'departemen'] : null;
    return `<h2>Atur blok ${JENIS[b.jenis][0].toLowerCase()}</h2>
      <label for="a-judul">Judul</label><input id="a-judul" data-atur="judul" maxlength="60" value="${aman(b.judul || '')}" placeholder="${aman(judul(b))}">
      ${qs ? `<label for="a-q">Sumber data</label><select id="a-q" data-atur="q">${opsi(qs, b.q)}</select>` : ''}
      ${per ? `<label for="a-per">Kelompokkan menurut</label><select id="a-per" data-atur="per">${opsi(per.map((x) => [x, x[0].toUpperCase() + x.slice(1)]), b.per)}</select>` : ''}
      ${b.jenis === 'teks' ? `<label for="a-isi">Isi catatan</label><textarea id="a-isi" data-atur="isi" rows="4" maxlength="400">${aman(b.isi || '')}</textarea>` : ''}
      <label for="a-lebar">Lebar</label><select id="a-lebar" data-atur="lebar">${opsi(Object.entries(LEBAR), b.lebar)}</select>
      <div class="baris-tombol"><button type="button" class="kedua" data-hapus>Hapus blok</button><button type="button" class="utama" data-tutup>Selesai</button></div>`;
  };

  const papan = () => {
    const d = data();
    $('.papan', el).innerHTML = blok.length ? blok.map((b, i) => `<section class="blok l${b.lebar}${pilih === i ? ' dipilih' : ''}" data-b="${i}"${sunting ? ' draggable="true"' : ''}>
      <h3>${aman(judul(b))}</h3>${halangan(b, d) ? `<p class="kecil">${halangan(b, d)}</p>` : isi[b.jenis](b, d)}
      ${sunting ? `<div class="alat"><button type="button" data-pindah="-1"${i ? '' : ' disabled'}>Majukan</button><button type="button" data-pindah="1"${i < blok.length - 1 ? '' : ' disabled'}>Mundurkan</button><button type="button" data-pilih>Atur</button></div>` : ''}</section>`).join('')
      : `<p class="kosong">${sunting ? 'Belum ada blok. Pilih satu dari daftar Tambah blok.' : 'Dashboard ini belum berisi blok. Tambahkan lewat Ubah susunan.'}</p>`;
  };
  const panel = () => { const p = $('.panel', el); if (p) p.innerHTML = setelan(); };
  const gambar = () => {
    const m = M();
    el.innerHTML = `<div class="lebar susun">
      <div class="susun-atas"><div><h2>${sunting ? 'Susunan dashboard' : 'Dashboard'}</h2><p>${sunting ? 'Pilih blok, atur sumber datanya, lalu susun urutannya. Blok juga bisa digeser.' : 'Beginilah dashboard terlihat oleh pengguna yang punya izin.'}</p></div>
        <a class="${sunting ? 'utama' : 'kedua'}" href="#q/${aman(mod)}/${sunting ? 'dashboard' : 'builder/dashboard'}">${sunting ? 'Lihat hasil' : 'Ubah susunan'}</a></div>
      <div class="saring-b">
        <div><label for="b-site">Site</label><select id="b-site">${opsi([['', 'Semua site'], ...m.site.map((x, i) => [i, x])], f.site)}</select></div>
        <div><label for="b-dep">Departemen</label><select id="b-dep">${opsi([['', 'Semua departemen'], ...m.departemen.map((x, i) => [i, x])], f.dep)}</select></div>
      </div>
      <div class="meja${sunting ? '' : ' tayang'}"><div class="papan"></div>${sunting ? '<aside class="panel" aria-label="Pengaturan blok"></aside>' : ''}</div></div>`;
    papan(); panel();
    $('#b-site', el).addEventListener('change', (e) => { f.site = e.target.value; papan(); });
    $('#b-dep', el).addEventListener('change', (e) => { f.dep = e.target.value; papan(); });
  };
  const pindah = (a, b) => { if (b < 0 || b >= blok.length || a === b) return; blok.splice(b, 0, blok.splice(a, 1)[0]); pilih = null; catat(); papan(); panel(); };
  const keSempit = (s) => { if (innerWidth < 960) $(s, el)?.scrollIntoView({ block: 'start' }); };

  const klik = (e) => {
    const t = e.target.closest('button'); if (!t) return;
    const i = +(t.closest('[data-b]')?.dataset.b ?? -1), D = t.dataset;
    if (D.tambah) {
      const q = { angka: 'semua', tren: 'semua', sebaran: (K().tanya.find((x) => x.jenis === 'pilihan') ?? skala()[0])?.kode }[D.tambah];
      blok.push({ jenis: D.tambah, lebar: D.tambah === 'angka' ? 2 : 3, ...(q && { q }), ...(D.tambah === 'batang' && { per: 'pertanyaan' }), ...(D.tambah === 'tabel' && { per: 'site' }) });
      pilih = blok.length - 1; catat(); papan(); panel(); $('.panel [data-atur]', el).focus({ preventScroll: true }); keSempit('.panel');
    }
    if ('pilih' in D) { pilih = i; papan(); panel(); $('.panel [data-atur]', el).focus({ preventScroll: true }); keSempit('.panel'); }
    if (D.pindah) { const ke = i + +D.pindah; pindah(i, ke); $(`[data-b="${ke}"] [data-pilih]`, el)?.focus(); }
    if ('hapus' in D) { blok.splice(pilih, 1); pilih = null; catat(); papan(); panel(); $('.palet button', el).focus(); }
    if ('tutup' in D) { const x = pilih; pilih = null; papan(); panel(); $(`[data-b="${x}"] [data-pilih]`, el)?.focus(); }
  };
  const ubah = (e) => { const k = e.target.dataset.atur; if (!k || !blok[pilih]) return; blok[pilih][k] = k === 'lebar' ? +e.target.value : e.target.value; catat(); papan(); };
  const mulaiGeser = (e) => { const b = e.target.closest?.('[data-b]'); if (b) { geser = +b.dataset.b; e.dataTransfer.effectAllowed = 'move'; e.dataTransfer.setData('text/plain', ''); } };
  const atasGeser = (e) => { if (geser !== null && e.target.closest('[data-b]')) e.preventDefault(); };
  const jatuh = (e) => { const b = e.target.closest('[data-b]'); if (geser !== null && b) { e.preventDefault(); pindah(geser, +b.dataset.b); } geser = null; };
  const PENDENGAR = { click: klik, input: ubah, dragstart: mulaiGeser, dragover: atasGeser, drop: jatuh, dragend: () => { geser = null; } };

  BAGIAN.builder = {
    buka(e, id, susun, fn) { el = e; mod = id; f = { site: '', dep: '' }; sunting = !!susun; kabari = fn; muat(); gambar(); Object.entries(PENDENGAR).forEach(([k, fn]) => el.addEventListener(k, fn)); },
    tutup() { Object.entries(PENDENGAR).forEach(([k, fn]) => el.removeEventListener(k, fn)); },
  };
}
