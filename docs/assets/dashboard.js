// Dashboard manajemen. Semua angka di berkas ini karangan untuk contoh.
{
  const IND = { 1: 'Partisipasi pekerja', 2: 'Tanggung jawab pimpinan', 3: 'Analisa dan statistik', 4: 'Upaya pengendalian' };
  // kode, nama, bobot (%), skor 1-5 tiap metode, usulan program
  const PAR = [
    ['1.1', 'Kepedulian dan perilaku terhadap risiko', 5, { KS: 4.2, FGD: 3.1, WWC: 3.0, OBS: 2.9, TD: 3.4 }, 'Kampanye Speak Up dan pengamatan perilaku oleh rekan kerja'],
    ['1.2', 'Keterlibatan pekerja dalam pengelolaan', 10, { KS: 3.9, FGD: 2.7, WWC: 2.8, TD: 3.0 }, 'Perwakilan pekerja di setiap rapat komite dan umpan balik laporan bahaya'],
    ['2.1', 'Implementasi kebijakan', 5, { KS: 4.1, FGD: 3.6, WWC: 3.5, TD: 3.8 }, ''],
    ['2.2', 'Kepemimpinan dan komitmen', 5, { KS: 4.0, FGD: 3.7, WWC: 3.6, TD: 3.7 }, ''],
    ['2.3', 'Kepatuhan dan penegakan peraturan', 5, { WWC: 3.8, TD: 4.0 }, ''],
    ['2.4', 'Peran, tanggung jawab, dan kewenangan', 4, { KS: 3.8, FGD: 3.4, WWC: 3.3, TD: 3.6 }, ''],
    ['2.5', 'Manajemen strategi dan operasi', 4, { FGD: 2.6, TD: 2.9 }, 'Turunkan target keselamatan menjadi indikator kinerja tiap departemen'],
    ['2.6', 'Informasi, komunikasi, dan konsultasi', 4, { KS: 3.9, FGD: 3.3, WWC: 3.4, OBS: 3.5, TD: 3.6 }, ''],
    ['2.7', 'Pengendalian mutu operasional', 4, { FGD: 3.2, WWC: 3.3, OBS: 3.1, TD: 3.5 }, 'Verifikasi lapangan untuk pemeriksaan harian peralatan'],
    ['2.8', 'Penjaminan mutu melalui audit internal', 4, { ANL: 4.0, TD: 4.1 }, ''],
    ['3.1', 'Analisa data kasus', 5, { ANL: 2.7, TD: 2.8 }, 'Analisa tren bulanan yang dibahas di rapat komite'],
    ['3.2', 'Investigasi kasus', 5, { FGD: 3.6, ANL: 3.9, TD: 3.9 }, ''],
    ['3.3', 'Statistik kinerja indikator tertinggal', 5, { TD: 4.4 }, ''],
    ['3.4', 'Pembelajaran organisasi', 5, { FGD: 2.3, TD: 2.6 }, 'Lembar pelajaran dari kejadian, disampaikan di P5M dalam 7 hari'],
    ['4.1', 'Pengendalian risiko berbasis tata kelola', 4, { FGD: 3.0, TD: 3.2 }, 'Tetapkan indikator risiko utama dan tinjau tiap tiga bulan'],
    ['4.2', 'Kesehatan kerja', 3, { WWC: 3.3, TD: 3.7 }, ''],
    ['4.3', 'Lingkungan kerja', 3, { WWC: 2.8, TD: 2.9 }, 'Pengukuran debu, bising, dan pencahayaan sesuai jadwal'],
    ['4.4', 'Rekayasa dan desain proses', 4, { FGD: 3.5, WWC: 3.6, OBS: 3.6, TD: 3.7 }, ''],
    ['4.5', 'Manajemen aset (SPIP)', 4, { FGD: 3.6, TD: 3.8 }, ''],
    ['4.6', 'Kehandalan pekerja', 3, { KS: 3.7, FGD: 3.2, WWC: 3.3, TD: 3.6 }, ''],
    ['4.7', 'Manajemen perubahan', 4, { FGD: 2.7, TD: 2.7 }, 'Formulir perubahan wajib sebelum mengganti alat, metode, atau orang kunci'],
    ['4.8', 'Keadaan darurat', 3, { TD: 3.0 }, 'Dua simulasi per tahun dengan evaluasi waktu tanggap'],
    ['4.9', 'Perusahaan jasa pertambangan', 1, {}, ''],
    ['4.10', 'Dokumen dan rekaman', 1, { FGD: 3.1, TD: 3.4 }, 'Satu daftar induk dokumen dengan tanggal tinjau'],
  ].map(([kode, nama, bobot, m, program]) => {
    const v = Object.values(m);
    return { kode, nama, bobot, m, program, persen: v.length ? (v.reduce((a, b) => a + b, 0) / v.length / 5) * 100 : null };
  });
  const METODE = { KS: 'Kuesioner', FGD: 'FGD', WWC: 'Wawancara', OBS: 'Observasi', ANL: 'Analisa data', TD: 'Dokumen' };
  const TARGET = 70;
  const gabung = (d) => { const a = d.filter((p) => p.persen !== null), w = a.reduce((x, p) => x + p.bobot, 0); return a.reduce((x, p) => x + p.persen * p.bobot, 0) / w; };
  const total = gabung(PAR);
  const ind = Object.entries(IND).map(([k, nama]) => { const d = PAR.filter((p) => p.kode[0] === k); return { k, nama, persen: gabung(d), bobot: d.reduce((a, p) => a + p.bobot, 0) }; });
  const beda = (p) => { const w = ['FGD', 'WWC'].filter((x) => p.m[x]).map((x) => p.m[x]); return p.m.KS && w.length ? p.m.KS - w.reduce((a, b) => a + b, 0) / w.length : 0; };
  const dampak = (p) => (p.bobot * (TARGET - p.persen)) / 100;
  const prioritas = PAR.filter((p) => p.persen !== null && bulat2(p.persen) < TARGET).sort((a, b) => dampak(b) - dampak(a));
  let el, ro, s = { urut: 'lemah', ind: '', pilih: prioritas[0].kode };

  // Penampang jenjang tambang. Sumbu mendatar adalah skor 0-100, jadi lebar jenjang = rentang tingkat.
  const profil = () => {
    const w = $('#profil', el).clientWidth, sempit = w < 640, h = sempit ? 250 : 330, x = (p) => (p / 100) * w;
    const dasar = h - 34, naik = sempit ? 27 : 40, y = (i) => dasar - 26 - i * naik;
    const kini = levelDari(total), iKini = LEVEL.indexOf(kini), xs = x(total);
    let d = `M0 ${dasar}`;
    LEVEL.forEach((l, i) => { const a = x(l.dari), b = x(LEVEL[i + 1]?.dari ?? 100), m = i ? Math.min(9, w / 70) : 0; d += `L${a} ${i ? y(i - 1) : y(0)}L${a + m} ${y(i)}L${b} ${y(i)}`; });
    d += `L${w} ${dasar}Z`;
    $('#profil', el).innerHTML = `<svg width="${w}" height="${h}" role="img" aria-label="Skor ${angka(total)} persen berada di jenjang ${kini.nama}">
      <defs><clipPath id="capai"><rect x="0" y="0" width="${xs}" height="${h}"/></clipPath></defs>
      <path d="${d}" class="batu"/><path d="${d}" class="batu capai" clip-path="url(#capai)"/>
      ${LEVEL.map((l, i) => { const a = x(l.dari), b = x(LEVEL[i + 1]?.dari ?? 100), t = (a + b) / 2;
        const label = sempit && i > 1 ? `<text transform="translate(${t + 4} ${dasar - 8}) rotate(-90)" class="nama-jenjang">${l.nama}</text>` : `<text x="${i ? t : 14}" y="${dasar - 10}" text-anchor="${i ? 'middle' : 'start'}" class="nama-jenjang">${l.nama}</text>`;
        return `${label}<rect x="${a + (i ? 9 : 0)}" y="${y(i) - 4}" width="${b - a - (i ? 9 : 0)}" height="4" fill="${l.warna}"/>${i ? `<text x="${a}" y="${h - 12}" text-anchor="middle" class="batas">${l.dari}</text>` : ''}`; }).join('')}
      <line x1="${xs}" x2="${xs}" y1="${y(iKini) - 4}" y2="${y(iKini) - (sempit ? 58 : 84)}" class="tiang"/>
      <path d="M${xs} ${y(iKini) - (sempit ? 58 : 84)}h${-(sempit ? 78 : 104)}v${sempit ? 28 : 36}h${sempit ? 78 : 104}z" class="bendera"/>
      <text x="${xs - (sempit ? 39 : 52)}" y="${y(iKini) - (sempit ? 38 : 59)}" text-anchor="middle" class="nilai-bendera">${angka(total)}</text>
    </svg>`;
  };

  const radar = () => {
    const R = 92, c = 130, titik = (i, p) => { const a = (i * Math.PI) / 2 - Math.PI / 2; return [c + Math.cos(a) * R * p / 100, c + Math.sin(a) * R * p / 100]; };
    const poli = (f) => ind.map((d, i) => titik(i, f(d)).map((n) => n.toFixed(1)).join()).join(' ');
    return `<svg viewBox="0 0 260 260" class="radar" role="img" aria-label="Grafik radar empat indikator">
      ${[50, 70, 80, 90, 100].map((p) => `<polygon points="${poli(() => p)}" class="${p === TARGET ? 'cincin target' : 'cincin'}"/>`).join('')}
      ${ind.map((d, i) => { const [a, b] = titik(i, 100); return `<line x1="${c}" y1="${c}" x2="${a}" y2="${b}" class="cincin"/>`; }).join('')}
      <polygon points="${poli((d) => d.persen)}" class="bidang"/>
      ${ind.map((d, i) => { const [a, b] = titik(i, d.persen); const [e, f] = titik(i, 117); return `<circle cx="${a}" cy="${b}" r="4.5" class="titik"/><text x="${e}" y="${f + 5}" text-anchor="middle">${d.k}</text>`; }).join('')}
    </svg>`;
  };

  const batang = () => {
    let d = PAR.filter((p) => !s.ind || p.kode[0] === s.ind);
    if (s.urut === 'lemah') d = [...d].sort((a, b) => (a.persen ?? 999) - (b.persen ?? 999));
    $('#batang', el).innerHTML = d.map((p) => {
      const l = p.persen === null ? null : levelDari(p.persen);
      return `<button type="button" class="batang" data-kode="${p.kode}" aria-pressed="${p.kode === s.pilih}">
        <span class="kode-item">${p.kode}</span><span class="nama-item">${p.nama}${beda(p) >= 1 ? '<em>Persepsi berbeda</em>' : ''}</span>
        <span class="jalur">${l ? `<i style="width:${p.persen}%;background:${l.warna}"></i>` : ''}<b style="left:${TARGET}%"></b></span>
        <span class="persen">${l ? angka(p.persen, 1) : 'N/A'}</span></button>`;
    }).join('');
    $$('.batang', el).forEach((b) => (b.onclick = () => { s.pilih = b.dataset.kode; $$('.batang', el).forEach((x) => x.setAttribute('aria-pressed', x === b)); rinci(); if (innerWidth < 960) $('#rinci-par', el).scrollIntoView({ behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start' }); }));
  };

  const rinci = () => {
    const p = PAR.find((x) => x.kode === s.pilih), g = beda(p), kerja = Object.entries(p.m);
    $('#rinci-par', el).innerHTML = `
      <h3>${p.kode} ${p.nama}</h3>
      ${p.persen === null ? '<p>Tidak berlaku pada periode ini, sehingga bobotnya tidak ikut dihitung.</p>' : `
      <p class="nilai-par">${angka(p.persen, 1)}% ${chip(levelDari(p.persen))}</p>
      <p>Bobot ${p.bobot}%. Rata-rata skor tiap metode, skala 1 sampai 5:</p>
      <dl class="metode">${kerja.map(([m, v]) => `<div><dt>${METODE[m]}</dt><dd><span class="jalur"><i style="width:${((v - 1) / 4) * 100}%"></i></span><b>${angka(v, 1)}</b></dd></div>`).join('')}</dl>
      ${g >= 1 ? `<p class="catatan-beda">Kuesioner ${angka(g, 1)} lebih tinggi daripada diskusi. Pekerja menilai keadaan lebih baik daripada yang terungkap di FGD dan wawancara.</p>` : ''}
      ${p.program ? `<h4>Program yang diusulkan</h4><p>${p.program}.</p>` : ''}`}`;
  };

  BAGIAN.dashboard = {
    judul: 'Dashboard',
    buka(e) {
      el = e;
      const l = levelDari(total), berikut = LEVEL[LEVEL.indexOf(l) + 1];
      el.innerHTML = `
      <section class="puncak"><div class="lebar">
        <div class="kepala"><h2 class="utama-skor">Site Contoh A berada di tingkat ${l.nama}</h2>
        <p>${berikut ? `Perlu ${angka(berikut.dari - bulat2(total))} poin lagi untuk naik ke ${berikut.nama}.` : 'Tingkat tertinggi sudah tercapai.'} Penilaian penuh 2026, semua butir sudah lengkap.</p></div>
        <div id="profil"></div></div></section>
      <section class="lebar indikator"><h2>Empat indikator</h2>
        <div class="dua">${radar()}
        <table><thead><tr><th>Indikator</th><th>Bobot</th><th>Skor</th><th>Tingkat</th></tr></thead><tbody>${ind.map((d) => `<tr><td>${d.k}. ${d.nama}</td><td>${d.bobot}%</td><td><b>${angka(d.persen, 1)}</b></td><td>${chip(levelDari(d.persen))}</td></tr>`).join('')}</tbody></table></div>
        <p class="kecil">Garis tebal pada radar adalah target ${TARGET}%.</p></section>
      <section class="lebar"><h2>24 parameter</h2>
        <div class="saring"><label for="s-ind">Indikator</label><select id="s-ind"><option value="">Semua</option>${ind.map((d) => `<option value="${d.k}">${d.k}. ${d.nama}</option>`).join('')}</select>
        <label for="s-urut">Urutkan</label><select id="s-urut"><option value="lemah">Terlemah dahulu</option><option value="kode">Menurut kode</option></select></div>
        <p class="kunci">${LEVEL.map(chip).join('')}<span class="chip"><i class="garis"></i>Target ${TARGET}%</span></p>
        <div class="parameter"><div id="batang"></div><aside id="rinci-par" aria-live="polite"></aside></div></section>
      <section class="lebar"><h2>Yang paling menaikkan skor jika diperbaiki</h2>
        <p>Diurutkan menurut bobot dikali selisih ke target, bukan hanya dari skor terendah.</p>
        <ol class="program">${prioritas.slice(0, 5).map((p) => `<li><div><h3>${p.nama}</h3><p>${p.program}.</p></div><p class="tambah"><b>+${angka(dampak(p))}</b> poin jika mencapai ${TARGET}%</p></li>`).join('')}</ol></section>`;
      profil(); batang(); rinci();
      ro = new ResizeObserver(profil); ro.observe($('#profil', el));
      $('#s-ind', el).onchange = (x) => { s.ind = x.target.value; batang(); };
      $('#s-urut', el).onchange = (x) => { s.urut = x.target.value; batang(); };
    },
    tutup() { ro?.disconnect(); },
  };
}
