// Kuesioner responden: dibuka lewat link, satu pertanyaan per layar, periksa, kirim.
// Alamat #k/<token> menentukan kuesioner dan site.
{
  const SKALA = ['Sangat tidak setuju', 'Tidak setuju', 'Netral', 'Setuju', 'Sangat setuju'];
  const UMUM = [
    ['kelamin', 'Jenis kelamin', ['Laki-laki', 'Perempuan']],
    ['pendidikan', 'Pendidikan terakhir', ['SD', 'SMP', 'SMA/SMK', 'D1-D3', 'S1/D4', 'S2 ke atas']],
    ['masa', 'Masa kerja', ['Kurang dari 1 tahun', '1-3 tahun', '3-5 tahun', '5-10 tahun', 'Lebih dari 10 tahun']],
    ['usia', 'Usia', ['Di bawah 21', '21-25', '26-30', '31-35', '36-40', '41-50', 'Di atas 50']],
  ];
  const awal = () => ({ langkah: 'buka', no: 0, umum: {}, jawab: {} });
  let s, el, pindah, id, L;
  const pakaiId = () => L.sampling?.kenal === 'id';
  const umum = () => [
    ...(L.sampling && !pakaiId() ? [['jabatan', 'Jabatan', L.sampling.kelompok.flatMap((k) => k.jabatan.map((j) => j.nama))]] : []),
    ...(L.departemen === undefined && !pakaiId() ? [['departemen', 'Departemen', master().departemen]] : []), ...L.umum];
  const setelahKenal = () => (umum().length ? ke('umum') : ke('tanya', 0));
  const label = (q) => { const j = s.jawab[q.kode]; return j === undefined || j === '' ? (q.jenis === 'teks' ? 'Tidak diisi' : 'Belum dijawab') : q.jenis === 'skala' ? SKALA[j - 1] : j; };
  const catat = () => simpan.tulis('ks-' + id, s);
  const ke = (langkah, no = s.no) => { s.langkah = langkah; s.no = no; catat(); gambar(); fokus(); };
  const fokus = () => { const h = $('h1', el); if (h) { h.tabIndex = -1; h.focus({ preventScroll: true }); } scrollTo(0, 0); };

  const bagian = {
    buka: () => `
      <h1>${aman(L.judul)}</h1>
      <p class="tempat">${aman([master().site[L.site], master().departemen[L.departemen]].filter(Boolean).join(', '))}</p>
      <p>${L.tanya.length} pertanyaan, sekitar ${L.menit} menit. ${pakaiId() ? 'ID dan nama hanya dipakai untuk memastikan setiap orang mengisi satu kali. Keduanya tidak disimpan bersama jawaban.' : 'Nama Anda tidak ditanyakan.'}</p>
      <p>Jawaban tersimpan di HP ini sampai Anda mengirimnya.</p>
      <button class="utama" type="button" data-mulai>Mulai mengisi</button>`,
    kenal: () => `
      <h1>Siapa Anda?</h1>
      <p>Isi seperti di kartu karyawan. Tim HSE melihat siapa yang sudah mengisi, tetapi tidak melihat jawabannya per orang.</p>
      <form id="f-kenal" novalidate>
        <label for="k-id">ID karyawan</label><input id="k-id" autocomplete="off" inputmode="numeric" maxlength="20">
        <label for="k-nama">Nama</label><input id="k-nama" autocomplete="off" maxlength="80">
        <p class="pesan" role="alert"></p><button class="utama">Lanjut</button>
      </form>
      <p class="kecil">Untuk contoh ini: ID 1001, nama Budi Contoh. Bisa juga 1002 Sari Contoh, 1003 Andi Contoh, atau 1004 Dewi Contoh.</p>`,
    umum: () => `
      <h1>Data umum</h1>
      <p>Dipakai untuk melihat hasil per kelompok. Kelompok dengan kurang dari 5 orang tidak ditampilkan.</p>
      <form id="f-umum" novalidate>
        ${umum().map(([k, l, o]) => `<label for="u-${k}">${l}</label>
          <select id="u-${k}" data-k="${k}"><option value="">Pilih</option>${o.map((x) => `<option${s.umum[k] === x ? ' selected' : ''}>${aman(x)}</option>`).join('')}</select>`).join('')}
        <p class="pesan" role="alert"></p>
        <button class="utama">Lanjut ke pertanyaan</button>
      </form>`,
    tanya: () => {
      const q = L.tanya[s.no], j = s.jawab[q.kode];
      const isian = q.jenis === 'teks'
        ? `<label class="sr" for="teks">Jawaban Anda</label><textarea id="teks" rows="5" maxlength="1000" placeholder="Boleh dikosongkan">${aman(j || '')}</textarea>`
        : `<div class="skala" role="radiogroup" aria-label="Jawaban Anda">${(q.jenis === 'skala' ? SKALA : q.pilihan).map((t, i) => { const n = q.jenis === 'skala' ? i + 1 : t;
          return `<button type="button" role="radio" aria-checked="${j === n}" data-n="${i + 1}">${q.jenis === 'skala' ? tangga(i + 1) : ''}<span>${aman(t)}</span></button>`; }).join('')}</div>`;
      return `
      <div class="maju"><span style="width:${((s.no + 1) / L.tanya.length) * 100}%"></span></div>
      <p class="hitung">Pertanyaan ${s.no + 1} dari ${L.tanya.length}</p>
      <h1 class="tanya">${aman(q.teks)}</h1>
      ${isian}
      <div class="baris-tombol">
        <button type="button" class="kedua" data-mundur>Kembali</button>
        ${j || q.jenis === 'teks' ? `<button type="button" class="${q.jenis === 'teks' ? 'utama' : 'kedua'}" data-maju>${s.no + 1 < L.tanya.length && !s.dariPeriksa ? 'Berikutnya' : 'Periksa jawaban'}</button>` : ''}
      </div>`;
    },
    periksa: () => `
      <h1>Periksa jawaban Anda</h1>
      <p>Ketuk satu baris untuk mengubahnya. Setelah dikirim, jawaban tidak bisa diubah.</p>
      <ol class="periksa">${L.tanya.map((q, i) => `<li><button type="button" data-ubah="${i}"><span>${aman(q.teks)}</span><strong>${aman(label(q))}</strong></button></li>`).join('')}</ol>
      <button class="utama" type="button" data-kirim>Kirim jawaban</button>`,
    selesai: () => `
      <div class="selesai">${tangga(5)}</div>
      <h1>Jawaban terkirim</h1>
      <p>Terima kasih. Anda boleh menutup halaman ini.</p>
      <button class="kedua" type="button" data-ulang>Ulangi contoh dari awal</button>`,
  };

  const gambar = () => {
    el.innerHTML = `<div class="ponsel"><section class="ks ks-${s.langkah}">${bagian[s.langkah]()}</section></div>`;
    $('[data-mulai]', el)?.addEventListener('click', () => (pakaiId() ? ke('kenal') : setelahKenal()));
    $('#f-kenal', el)?.addEventListener('submit', (e) => {
      e.preventDefault();
      const rapi = (x) => x.trim().toLowerCase().replace(/\s+/g, ' '), no = $('#k-id', el).value.trim(), nama = rapi($('#k-nama', el).value);
      const o = KARYAWAN.find((x) => x.id === no && rapi(x.nama) === nama);
      const pesan = !no || !nama ? 'Isi ID dan nama dahulu.' : !o ? 'ID dan nama tidak cocok dengan daftar karyawan. Periksa lagi, atau hubungi tim HSE.' : gudang.hadir(L.q).some((h) => h.id === no) ? 'ID ini sudah mengisi kuesioner. Terima kasih.' : '';
      if (pesan) { $('.pesan', el).textContent = pesan; $(no && !nama ? '#k-nama' : '#k-id', el).focus(); return; }
      s.orang = no; setelahKenal();
    });
    $('#teks', el)?.addEventListener('input', (e) => { s.jawab[L.tanya[s.no].kode] = e.target.value.trim(); catat(); });
    $$('select', el).forEach((x) => x.addEventListener('change', () => { s.umum[x.dataset.k] = x.value; catat(); }));
    $('#f-umum', el)?.addEventListener('submit', (e) => {
      e.preventDefault();
      const kosong = umum().find(([k]) => !s.umum[k]);
      if (!kosong) return ke('tanya', 0);
      $('.pesan', el).textContent = `Pilih ${kosong[1].toLowerCase()} dahulu.`;
      $('#u-' + kosong[0], el).focus();
    });
    const maju = () => (s.no + 1 < L.tanya.length && !s.dariPeriksa ? ke('tanya', s.no + 1) : (s.dariPeriksa = false, ke('periksa')));
    const pilihan = $$('.skala button', el);
    pilihan.forEach((b, i) => {
      b.tabIndex = b.getAttribute('aria-checked') === 'true' || (i === 0 && !$('.skala [aria-checked=true]', el)) ? 0 : -1;
      b.addEventListener('click', () => {
        clearTimeout(pindah);
        { const q = L.tanya[s.no]; s.jawab[q.kode] = q.jenis === 'skala' ? i + 1 : q.pilihan[i]; } catat();
        pilihan.forEach((x) => x.setAttribute('aria-checked', x === b));
        pindah = setTimeout(maju, 260);
      });
      b.addEventListener('keydown', (e) => {
        const d = { ArrowDown: 1, ArrowRight: 1, ArrowUp: -1, ArrowLeft: -1 }[e.key];
        if (d) { e.preventDefault(); pilihan[(i + d + pilihan.length) % pilihan.length].focus(); }
      });
    });
    $('[data-mundur]', el)?.addEventListener('click', () => { clearTimeout(pindah); s.no ? ke('tanya', s.no - 1) : ke(umum().length ? 'umum' : pakaiId() ? 'kenal' : 'buka'); });
    $('[data-maju]', el)?.addEventListener('click', () => { clearTimeout(pindah); maju(); });
    $$('[data-ubah]', el).forEach((b) => b.addEventListener('click', () => { s.dariPeriksa = true; ke('tanya', +b.dataset.ubah); }));
    $('[data-kirim]', el)?.addEventListener('click', () => {
      if (!L.tanya.every((q) => q.jenis === 'teks' || s.jawab[q.kode] !== undefined)) return;
      const o = pakaiId() ? KARYAWAN.find((x) => x.id === s.orang) : null;
      if (pakaiId() && (!o || gudang.hadir(L.q).some((h) => h.id === o.id))) return ke('kenal');
      // Kehadiran dan jawaban disimpan terpisah, tanpa penghubung.
      if (L.sampling) gudang.catatHadir(L.q, { jabatan: o ? o.jabatan : s.umum.jabatan, ...(o && { id: o.id }) });
      if (!L.khusus) gudang.terima(L.q, { site: L.site, dep: L.departemen ?? (o ? o.dep : master().departemen.indexOf(s.umum.departemen)), bulan: 5, link: id, j: s.jawab });
      s.jawab = {}; delete s.orang; ke('selesai');
    });
    $('[data-ulang]', el)?.addEventListener('click', () => { s = awal(); ke('buka'); });
  };

  const tolak = (judul, isi) => { el.innerHTML = `<div class="ponsel"><section class="ks"><h1>${judul}</h1><p>${isi}</p></section></div>`; };
  LAYAR.k = {
    judul: 'Kuesioner',
    buka(e, token) {
      el = e; id = token;
      const l = gudang.link().find((x) => x.t === token), q = l?.buka && gudang.ambil(l.q);
      if (!q) return tolak('Link ini tidak aktif', 'Kuesioner sudah ditutup atau alamatnya salah. Minta link terbaru dari tim HSE di site Anda.');
      s = simpan.baca('ks-' + id, awal());
      if (l.batas && s.langkah !== 'selesai' && gudang.data(l.q).filter((r) => r.link === token).length >= l.batas) return tolak('Kuesioner sudah penuh', 'Jumlah jawaban untuk link ini sudah tercapai. Terima kasih atas kesediaan Anda.');
      const tanya = q.tanya.filter((x) => !x.mati);
      L = { q: l.q, khusus: q.khusus, sampling: gudang.sampling(l.q), judul: q.khusus ? 'Kuesioner keselamatan pertambangan' : q.nama, site: l.site, departemen: l.dep, umum: q.khusus ? UMUM : [], tanya, menit: Math.max(1, Math.round(tanya.length * 0.35)) };
      if (!tanya.length) return tolak('Kuesioner belum siap', 'Belum ada pertanyaan yang bisa diisi. Coba lagi nanti.');
      if (s.no >= tanya.length || (s.langkah === 'periksa' && tanya.some((x) => x.jenis !== 'teks' && s.jawab[x.kode] === undefined))) s = awal();
      if (pakaiId() ? !s.orang && !['buka', 'kenal', 'selesai'].includes(s.langkah) : s.langkah === 'kenal') s.langkah = 'buka';
      gambar();
    },
    tutup() { clearTimeout(pindah); },
  };
}
