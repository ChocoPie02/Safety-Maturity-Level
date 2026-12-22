// Observasi lapangan oleh assessor: daftar item di kiri, rubrik di kanan. Di HP bergantian.
{
  const SESI = { site: 'Site Contoh A', metode: 'Observasi', lokasi: ['Area pit', 'Workshop', 'Gudang handak', 'Jalan angkut'] };
  const NAMA = LEVEL.map((l) => l.nama);
  let s, el, foto = {};
  const isi = (k) => (s.nilai[k] ??= { skor: null, na: false, catatan: '' });
  const catat = () => simpan.tulis('obs', s);
  const adaBukti = (k) => isi(k).catatan.trim().length > 0 || (foto[k]?.length ?? 0) > 0;
  const lengkap = (k) => { const n = isi(k); return n.na ? !!n.catatan.trim() : !!n.skor && (n.skor < 4 || adaBukti(k)); };
  const jumlah = () => SML_OBS.filter((o) => lengkap(o.kode)).length;
  const status = (k) => { const n = isi(k); return n.na ? 'N/A' : n.skor ? String(n.skor) : ''; };

  const daftar = () => `
    <aside class="daftar">
      <h2>Observasi lapangan</h2>
      <p>${SESI.site}. ${jumlah()} dari ${SML_OBS.length} item selesai.</p>
      <div class="maju"><span style="width:${(jumlah() / SML_OBS.length) * 100}%"></span></div>
      <label for="lokasi">Lokasi observasi</label>
      <select id="lokasi"><option value="">Pilih lokasi</option>${SESI.lokasi.map((l) => `<option${s.lokasi === l ? ' selected' : ''}>${l}</option>`).join('')}</select>
      <ul>${SML_OBS.map((o, i) => `<li><button type="button" data-i="${i}" ${i === s.no ? 'aria-current="true"' : ''}>
        <span class="kode-item">${o.kode}</span><span class="nama-item">${aman(o.nama)}</span>
        <span class="skor-item ${lengkap(o.kode) ? 'ok' : status(o.kode) ? 'kurang' : ''}">${status(o.kode) || '<span class="sr">Belum diisi</span>'}</span></button></li>`).join('')}</ul>
      <p class="pesan" id="pesan-kirim" role="alert"></p>
      <button type="button" class="utama" data-kirim>Kirim observasi</button>
    </aside>`;

  const rinci = () => {
    const o = SML_OBS[s.no], n = isi(o.kode), perlu = n.na || n.skor >= 4;
    return `
    <section class="rinci">
      <button type="button" class="kedua hanya-hp" data-daftar>Lihat semua item</button>
      <p class="hitung">Item ${o.kode}</p>
      <h2>${aman(o.nama)}</h2>
      <div class="rubrik" role="radiogroup" aria-label="Rubrik item ${o.kode}">
        ${o.rubrik.map((r, i) => `<button type="button" role="radio" aria-checked="${!n.na && n.skor === i + 1}" data-n="${i + 1}">
          <span class="tinggi">${tangga(i + 1)}<b>${i + 1}</b></span><span><strong>${NAMA[i]}</strong>${aman(r)}</span></button>`).join('')}
      </div>
      <label class="centang"><input type="checkbox" id="na" ${n.na ? 'checked' : ''}> Tidak berlaku di lokasi ini (N/A)</label>
      <label for="catatan">${n.na ? 'Alasan tidak berlaku' : 'Catatan pengamatan'}</label>
      <textarea id="catatan" rows="3" placeholder="${n.na ? 'Misalnya: tidak ada kegiatan peledakan di lokasi ini' : 'Tulis apa yang Anda lihat, bukan kesimpulan'}">${aman(n.catatan)}</textarea>
      <div class="foto">
        <label class="kedua tombol" for="foto">Tambah foto</label><input type="file" id="foto" accept="image/*" multiple class="sr">
        <div class="kisi">${(foto[o.kode] || []).map((u, i) => `<figure><img src="${u}" alt="Foto bukti ${i + 1}"><button type="button" data-buang="${i}" aria-label="Hapus foto ${i + 1}">Hapus</button></figure>`).join('')}</div>
      </div>
      <p class="aturan ${perlu && !lengkap(o.kode) ? 'aktif' : ''}" id="aturan">${n.na ? 'N/A perlu alasan tertulis.' : 'Skor 4 dan 5 perlu catatan atau foto.'}</p>
      <div class="baris-tombol lengket">
        <button type="button" class="kedua" data-geser="-1" ${s.no ? '' : 'disabled'}>Sebelumnya</button>
        <button type="button" class="utama" data-geser="1">${s.no + 1 < SML_OBS.length ? 'Item berikutnya' : 'Kembali ke daftar'}</button>
      </div>
    </section>`;
  };

  const gambar = () => {
    if (s.terkirim) {
      el.innerHTML = `<div class="ponsel"><section class="ks"><div class="selesai">${tangga(5)}</div><h1>Observasi terkirim</h1>
        <p>${SML_OBS.length} item di ${aman(s.lokasi)} sudah masuk perhitungan skor. Selama periode masih dibuka, isian ini masih bisa Anda ubah.</p>
        <div class="baris-tombol"><button class="kedua" type="button" id="ubah">Ubah isian</button><button class="kedua" type="button" id="ulang">Ulangi contoh</button></div></section></div>`;
      $('#ubah', el).onclick = () => { s.terkirim = false; catat(); gambar(); };
      $('#ulang', el).onclick = () => { s = awal(); foto = {}; catat(); gambar(); };
      return;
    }
    el.innerHTML = `<div class="kerja ${s.buka ? 'buka-item' : ''}">${daftar()}${rinci()}</div>`;
    const k = SML_OBS[s.no].kode;
    $('#lokasi', el).onchange = (e) => { s.lokasi = e.target.value; catat(); $('#pesan-kirim', el).textContent = ''; };
    $$('[data-i]', el).forEach((b) => (b.onclick = () => buka(+b.dataset.i)));
    $$('.rubrik button', el).forEach((b, i, semua) => {
      const ada = !isi(k).na && isi(k).skor;
      b.tabIndex = (ada ? isi(k).skor === i + 1 : i === 0) ? 0 : -1;
      b.onclick = () => { const n = isi(k); if (n.na) { n.na = false; n.catatan = ''; } n.skor = i + 1; catat(); segar(`.rubrik [data-n="${i + 1}"]`); };
      b.onkeydown = (e) => { const d = { ArrowDown: 1, ArrowRight: 1, ArrowUp: -1, ArrowLeft: -1 }[e.key]; if (d) { e.preventDefault(); semua[(i + d + 5) % 5].focus(); } };
    });
    $('#na', el).onchange = (e) => { const n = isi(k); n.na = e.target.checked; if (n.na) n.skor = null; catat(); segar('#na'); };
    $('#catatan', el).oninput = (e) => {
      isi(k).catatan = e.target.value; catat();
      const n = isi(k);
      $('#aturan', el).classList.toggle('aktif', (n.na || n.skor >= 4) && !lengkap(k));
    };
    $('#catatan', el).onchange = () => { $('.daftar', el).outerHTML = daftar(); pasangDaftar(); };
    $('#foto', el).onchange = (e) => { foto[k] = [...(foto[k] || []), ...[...e.target.files].filter((f) => f.type.startsWith('image/')).map((f) => URL.createObjectURL(f))]; segar('#foto'); };
    $$('[data-buang]', el).forEach((b) => (b.onclick = () => { URL.revokeObjectURL(foto[k].splice(+b.dataset.buang, 1)[0]); segar('#foto'); }));
    $('[data-daftar]', el).onclick = keDaftar;
    $$('[data-geser]', el).forEach((b) => (b.onclick = () => { const t = s.no + +b.dataset.geser; t >= SML_OBS.length ? keDaftar() : buka(t); }));
    pasangKirim();
  };
  const pasangDaftar = () => {
    $('#lokasi', el).onchange = (e) => { s.lokasi = e.target.value; catat(); };
    $$('[data-i]', el).forEach((b) => (b.onclick = () => buka(+b.dataset.i)));
    pasangKirim();
  };
  const pasangKirim = () => {
    $('[data-kirim]', el).onclick = () => {
      const p = $('#pesan-kirim', el), kurang = SML_OBS.filter((o) => !lengkap(o.kode));
      if (!s.lokasi) { p.textContent = 'Pilih lokasi observasi dahulu.'; $('#lokasi', el).focus(); return; }
      if (kurang.length) { p.textContent = `Masih ada ${kurang.length} item yang belum lengkap: ${kurang.map((o) => o.kode).join(', ')}.`; return; }
      s.terkirim = true; catat(); gambar(); scrollTo(0, 0);
    };
  };
  // Gambar ulang tanpa memindahkan posisi gulir atau fokus.
  const segar = (sel) => { const y = scrollY; gambar(); scrollTo(0, y); $(sel, el)?.focus({ preventScroll: true }); };
  const buka = (i) => { s.no = i; s.buka = true; catat(); gambar(); scrollTo(0, 0); };
  const keDaftar = () => { s.buka = false; catat(); gambar(); scrollTo(0, 0); };
  const awal = () => ({ no: 2, buka: false, lokasi: 'Workshop', terkirim: false, nilai: {
    '1.1.1': { skor: 3, na: false, catatan: '' },
    '1.1.2': { skor: 4, na: false, catatan: 'Operator mengingatkan rekan yang belum memakai pelindung telinga.' },
  } });

  BAGIAN.assessor = { judul: 'Assessor', buka(e) { el = e; s = simpan.baca('obs', null) || awal(); gambar(); } };
}
