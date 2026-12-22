// Kuesioner pekerja: kode, data umum, satu pernyataan per layar, periksa, kirim.
{
  const KODE = '7K4QM2';
  const SKALA = ['Sangat tidak setuju', 'Tidak setuju', 'Netral', 'Setuju', 'Sangat setuju'];
  const UMUM = [
    ['departemen', 'Departemen', ['Produksi', 'Plant', 'HSE', 'Logistik', 'HRGA']],
    ['kelamin', 'Jenis kelamin', ['Laki-laki', 'Perempuan']],
    ['pendidikan', 'Pendidikan terakhir', ['SD', 'SMP', 'SMA/SMK', 'D1-D3', 'S1/D4', 'S2 ke atas']],
    ['masa', 'Masa kerja', ['Kurang dari 1 tahun', '1-3 tahun', '3-5 tahun', '5-10 tahun', 'Lebih dari 10 tahun']],
    ['usia', 'Usia', ['Di bawah 21', '21-25', '26-30', '31-35', '36-40', '41-50', 'Di atas 50']],
  ];
  const awal = () => ({ langkah: 'kode', no: 0, umum: {}, jawab: {} });
  let s, el, pindah;
  const catat = () => simpan.tulis('ks', s);
  const ke = (langkah, no = s.no) => { s.langkah = langkah; s.no = no; catat(); gambar(); fokus(); };
  const fokus = () => { const h = $('h1', el); if (h) { h.tabIndex = -1; h.focus({ preventScroll: true }); } scrollTo(0, 0); };

  const bagian = {
    kode: () => `
      <h1>Kuesioner keselamatan pertambangan</h1>
      <p>13 pernyataan, sekitar 5 menit. Nama Anda tidak ditanyakan, dan jawaban tidak dihubungkan dengan kode ini.</p>
      <form id="f-kode" novalidate>
        <label for="kode">Kode di kartu Anda</label>
        <input id="kode" class="kode" autocomplete="off" autocapitalize="characters" maxlength="7" placeholder="7K4-QM2" aria-describedby="pesan-kode">
        <p id="pesan-kode" class="pesan" role="alert"></p>
        <button class="utama">Mulai mengisi</button>
      </form>
      <p class="kecil">Untuk contoh ini, pakai kode 7K4-QM2.</p>`,
    umum: () => `
      <h1>Data umum</h1>
      <p>Dipakai untuk melihat hasil per kelompok. Kelompok dengan kurang dari 5 orang tidak ditampilkan.</p>
      <form id="f-umum" novalidate>
        ${UMUM.map(([k, l, o]) => `<label for="u-${k}">${l}</label>
          <select id="u-${k}" data-k="${k}"><option value="">Pilih</option>${o.map((x) => `<option${s.umum[k] === x ? ' selected' : ''}>${x}</option>`).join('')}</select>`).join('')}
        <p class="pesan" role="alert"></p>
        <button class="utama">Lanjut ke pernyataan</button>
      </form>`,
    tanya: () => {
      const q = SML_KS[s.no], j = s.jawab[q.kode];
      return `
      <div class="maju"><span style="width:${((s.no + 1) / SML_KS.length) * 100}%"></span></div>
      <p class="hitung">Pernyataan ${s.no + 1} dari ${SML_KS.length}</p>
      <h1 class="tanya">${aman(q.teks)}</h1>
      <div class="skala" role="radiogroup" aria-label="Jawaban Anda">
        ${SKALA.map((t, i) => `<button type="button" role="radio" aria-checked="${j === i + 1}" data-n="${i + 1}">${tangga(i + 1)}<span>${t}</span></button>`).join('')}
      </div>
      <div class="baris-tombol">
        <button type="button" class="kedua" data-mundur>Kembali</button>
        ${j ? `<button type="button" class="kedua" data-maju>${s.no + 1 < SML_KS.length ? 'Berikutnya' : 'Periksa jawaban'}</button>` : ''}
      </div>`;
    },
    periksa: () => `
      <h1>Periksa jawaban Anda</h1>
      <p>Ketuk satu baris untuk mengubahnya. Setelah dikirim, jawaban tidak bisa diubah.</p>
      <ol class="periksa">${SML_KS.map((q, i) => `<li><button type="button" data-ubah="${i}"><span>${aman(q.teks)}</span><strong>${SKALA[s.jawab[q.kode] - 1] || 'Belum dijawab'}</strong></button></li>`).join('')}</ol>
      <button class="utama" type="button" data-kirim>Kirim jawaban</button>`,
    selesai: () => `
      <div class="selesai">${tangga(5)}</div>
      <h1>Jawaban terkirim</h1>
      <p>Terima kasih. Kode Anda sudah terpakai dan tidak bisa digunakan lagi. Anda boleh menutup halaman ini.</p>
      <button class="kedua" type="button" data-ulang>Ulangi contoh dari awal</button>`,
  };

  const gambar = () => {
    el.innerHTML = `<div class="ponsel"><section class="ks ks-${s.langkah}">${bagian[s.langkah]()}</section></div>`;
    $('#f-kode', el)?.addEventListener('submit', (e) => {
      e.preventDefault();
      const v = $('#kode', el).value.toUpperCase().replace(/[^A-Z0-9]/g, '');
      if (v === KODE) return ke('umum');
      $('.pesan', el).textContent = v ? 'Kode tidak dikenali. Periksa lagi 6 huruf dan angka di kartu Anda.' : 'Masukkan kode dari kartu Anda.';
      $('#kode', el).focus();
    });
    $$('select', el).forEach((x) => x.addEventListener('change', () => { s.umum[x.dataset.k] = x.value; catat(); }));
    $('#f-umum', el)?.addEventListener('submit', (e) => {
      e.preventDefault();
      const kosong = UMUM.find(([k]) => !s.umum[k]);
      if (!kosong) return ke('tanya', 0);
      $('.pesan', el).textContent = `Pilih ${kosong[1].toLowerCase()} dahulu.`;
      $('#u-' + kosong[0], el).focus();
    });
    const maju = () => (s.no + 1 < SML_KS.length && !s.dariPeriksa ? ke('tanya', s.no + 1) : (s.dariPeriksa = false, ke('periksa')));
    const pilihan = $$('.skala button', el);
    pilihan.forEach((b, i) => {
      b.tabIndex = b.getAttribute('aria-checked') === 'true' || (i === 0 && !$('.skala [aria-checked=true]', el)) ? 0 : -1;
      b.addEventListener('click', () => {
        clearTimeout(pindah);
        s.jawab[SML_KS[s.no].kode] = +b.dataset.n; catat();
        pilihan.forEach((x) => x.setAttribute('aria-checked', x === b));
        pindah = setTimeout(maju, 260);
      });
      b.addEventListener('keydown', (e) => {
        const d = { ArrowDown: 1, ArrowRight: 1, ArrowUp: -1, ArrowLeft: -1 }[e.key];
        if (d) { e.preventDefault(); pilihan[(i + d + 5) % 5].focus(); }
      });
    });
    $('[data-mundur]', el)?.addEventListener('click', () => { clearTimeout(pindah); s.no ? ke('tanya', s.no - 1) : ke('umum'); });
    $('[data-maju]', el)?.addEventListener('click', () => { clearTimeout(pindah); maju(); });
    $$('[data-ubah]', el).forEach((b) => b.addEventListener('click', () => { s.dariPeriksa = true; ke('tanya', +b.dataset.ubah); }));
    $('[data-kirim]', el)?.addEventListener('click', () => ke('selesai'));
    $('[data-ulang]', el)?.addEventListener('click', () => { s = awal(); ke('kode'); });
  };

  LAYAR.kuesioner = { judul: 'Kuesioner', buka(e) { el = e; s = simpan.baca('ks', awal()); gambar(); }, tutup() { clearTimeout(pindah); } };
}
