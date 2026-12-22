// Halaman admin: masuk, daftar kuesioner, dan halaman tiap kuesioner dengan tab sendiri.
{
  LAYAR.masuk = {
    judul: 'Masuk',
    buka(el) {
      el.innerHTML = `<div class="ponsel masuk"><h1>Masuk ke ${aman(master().nama)}</h1>
        <p>Halaman ini untuk tim HSE. Jika Anda ingin mengisi kuesioner, pakai link atau QR dari tim HSE di site Anda.</p>
        <button type="button" class="utama">Masuk sebagai contoh admin</button>
        <p class="kecil">Contoh ini tidak memakai kata sandi. Aplikasi jadinya memakai akun masing-masing.</p></div>`;
      $('.utama', el).onclick = () => { sesi.atur(true); location.hash = 'daftar'; };
    },
  };

  LAYAR.daftar = {
    judul: 'Kuesioner',
    buka(el) {
      const q = gudang.semua(), l = gudang.link();
      el.innerHTML = `<div class="lebar atur"><h1>Kuesioner</h1><p>Tiap kuesioner punya builder, link, jawaban, dan dashboard sendiri.</p>
        <ul class="kartu">${Object.entries(q).map(([id, x]) => `<li><a href="#q/${aman(id)}"><strong>${aman(x.nama)}</strong>
          <span>${x.khusus ? 'Modul khusus dengan penilaian assessor' : `${x.tanya.length} pertanyaan, ${gudang.data(id).length} jawaban`}, ${l.filter((k) => k.q === id && k.buka).length} link terbuka</span></a></li>`).join('')}</ul>
        <form class="baru" novalidate><label for="baru">Buat kuesioner baru</label><div><input id="baru" maxlength="60" placeholder="Misalnya: Evaluasi induksi"><button class="utama">Buat kuesioner</button></div><p class="pesan" role="alert"></p></form></div>`;
      $('form', el).onsubmit = (e) => {
        e.preventDefault(); const nama = $('#baru', el).value.trim();
        if (!nama) { $('.pesan', el).textContent = 'Isi nama kuesioner dahulu.'; $('#baru', el).focus(); return; }
        const id = 'k' + gudang.token(); gudang.tulis(id, { nama, tanya: [], blok: [] }); location.hash = `q/${id}/builder`;
      };
    },
  };

  // ---- Tab pertanyaan
  let ubah = null, kabariBuilder;
  const tabTanya = (el, id) => {
    const q = gudang.ambil(id), d = gudang.data(id);
    if (q.khusus) {
      el.innerHTML = `<div class="lebar isi-tab"><p>Pertanyaan SML mengikuti standar 194 item dan bobotnya, sehingga dikelola di data master, bukan di sini. Ini 13 pernyataan untuk Non Pengawas.</p>
        <ol class="soal">${q.tanya.map((x) => `<li><div><strong>${aman(x.teks)}</strong><span>${x.kode}, skala 1-5</span></div></li>`).join('')}</ol></div>`;
      return;
    }
    const n = (k) => d.filter((r) => r.j[k] !== undefined && r.j[k] !== '').length;
    const form = () => { const x = ubah === 'baru' ? { jenis: 'skala', teks: '' } : q.tanya[ubah], kunci = ubah !== 'baru' && n(x.kode) > 0;
      return `<form class="borang" novalidate><h2>${ubah === 'baru' ? 'Pertanyaan baru' : 'Ubah pertanyaan'}</h2>
        <label for="p-teks">Pertanyaan</label><textarea id="p-teks" rows="2" maxlength="300">${aman(x.teks)}</textarea>
        <label for="p-jenis">Jenis jawaban</label><select id="p-jenis"${kunci ? ' disabled' : ''}>${Object.entries(JENIS_TANYA).map(([k, t]) => `<option value="${k}"${k === x.jenis ? ' selected' : ''}>${t}</option>`).join('')}</select>
        <div id="p-kotak"${x.jenis === 'pilihan' ? '' : ' hidden'}><label for="p-pilihan">Pilihan, satu per baris</label><textarea id="p-pilihan" rows="4"${kunci ? ' disabled' : ''}>${aman((x.pilihan || []).join('\n'))}</textarea></div>
        ${kunci ? '<p class="kecil">Jenis dan pilihan terkunci karena sudah ada jawaban.</p>' : ''}
        <p class="pesan" role="alert"></p><div class="baris-tombol kiri"><button class="utama">Simpan pertanyaan</button><button type="button" class="kedua" data-batal>Batal</button></div></form>`; };
    el.innerHTML = `<div class="lebar isi-tab"><p>Urutan di sini sama dengan urutan yang dilihat responden.</p>
      ${q.tanya.length ? `<ol class="soal">${q.tanya.map((x, i) => (ubah === i ? `<li class="lebar-penuh">${form()}</li>` : `<li class="${x.mati ? 'mati' : ''}"><div><strong>${aman(x.teks)}</strong><span>${JENIS_TANYA[x.jenis]}${x.jenis === 'pilihan' ? `: ${aman(x.pilihan.join(', '))}` : ''}. ${n(x.kode)} jawaban${x.mati ? '. Tidak ditampilkan ke responden' : ''}</span></div>
        <div class="alat"><button type="button" data-p="naik" data-i="${i}"${i ? '' : ' disabled'}>Naik</button><button type="button" data-p="turun" data-i="${i}"${i < q.tanya.length - 1 ? '' : ' disabled'}>Turun</button><button type="button" data-p="ubah" data-i="${i}">Ubah</button>
        ${n(x.kode) ? `<button type="button" data-p="mati" data-i="${i}">${x.mati ? 'Tampilkan lagi' : 'Sembunyikan'}</button>` : `<button type="button" data-p="hapus" data-i="${i}">Hapus</button>`}</div></li>`)).join('')}</ol>` : '<p class="kosong">Belum ada pertanyaan. Tambahkan yang pertama.</p>'}
      ${ubah === 'baru' ? form() : '<button type="button" class="utama" data-p="baru">Tambah pertanyaan</button>'}
      <p class="kecil">Pertanyaan yang sudah punya jawaban tidak bisa dihapus, hanya disembunyikan. Jawabannya tetap ada di dashboard.</p></div>`;
    const lagi = (sel) => { tabTanya(el, id); kabariBuilder(); $(sel, el)?.focus(); };
    $$('[data-p]', el).forEach((b) => (b.onclick = () => {
      const i = +b.dataset.i, p = b.dataset.p;
      if (p === 'baru' || p === 'ubah') { ubah = p === 'baru' ? 'baru' : i; return lagi('#p-teks'); }
      if (p === 'hapus') q.tanya.splice(i, 1);
      if (p === 'mati') q.tanya[i].mati = !q.tanya[i].mati;
      const ke = i + (p === 'naik' ? -1 : p === 'turun' ? 1 : 0);
      if (ke !== i) q.tanya.splice(ke, 0, q.tanya.splice(i, 1)[0]);
      ubah = null; gudang.tulis(id, q); lagi(`[data-p="ubah"][data-i="${Math.min(ke, q.tanya.length - 1)}"]`);
    }));
    if (ubah === null) return;
    $('#p-teks', el).focus();
    $('#p-jenis', el).onchange = (e) => { $('#p-kotak', el).hidden = e.target.value !== 'pilihan'; };
    $('[data-batal]', el).onclick = () => { ubah = null; lagi('[data-p="baru"]'); };
    $('.borang', el).onsubmit = (e) => {
      e.preventDefault();
      const teks = $('#p-teks', el).value.trim(), jenis = $('#p-jenis', el).value, pilihan = [...new Set($('#p-pilihan', el).value.split('\n').map((x) => x.trim()).filter(Boolean))];
      const salah = !teks ? ['Tulis pertanyaannya dahulu.', '#p-teks'] : jenis === 'pilihan' && pilihan.length < 2 ? ['Isi sedikitnya dua pilihan yang berbeda.', '#p-pilihan'] : null;
      if (salah) { $('.pesan', el).textContent = salah[0]; $(salah[1], el).focus(); return; }
      const x = { ...(ubah === 'baru' ? { kode: 'p' + gudang.token() } : q.tanya[ubah]), teks, jenis }; delete x.pilihan; if (jenis === 'pilihan') x.pilihan = pilihan;
      if (ubah === 'baru') q.tanya.push(x); else q.tanya[ubah] = x;
      ubah = null; gudang.tulis(id, q); lagi('[data-p="baru"]');
    };
  };

  // ---- Tab link
  const tabLink = (el, id) => {
    const semua = gudang.link(), m = master(), d = gudang.data(id), siap = gudang.ambil(id).tanya.some((x) => !x.mati);
    const alamat = (t) => `${location.href.split('#')[0]}#k/${t}`;
    el.innerHTML = `<div class="lebar isi-tab"><p>Link hanya terlihat di halaman ini, setelah login. Bagikan langsung ke responden yang dituju. Tidak ada halaman publik yang mendaftar kuesioner.</p>
      <ul class="soal tautan">${semua.map((l, i) => (l.q !== id ? '' : `<li class="${l.buka ? '' : 'mati'}"><div><strong>${aman([m.site[l.site], m.departemen[l.dep]].filter(Boolean).join(', '))}</strong><span>${l.buka ? 'Terbuka' : 'Ditutup'}${l.batas ? `, paling banyak ${l.batas} jawaban` : ', tanpa batas jawaban'}</span><code>${aman(alamat(l.t))}</code></div>
        <div class="alat"><button type="button" data-salin="${i}">Salin link</button><a href="#k/${l.t}" target="_blank" rel="noopener">Coba sebagai responden</a><button type="button" data-tutup="${i}">${l.buka ? 'Tutup link' : 'Buka lagi'}</button></div></li>`)).join('') || '<li class="kosong">Belum ada link.</li>'}</ul>
      <p class="pesan ok" role="status"></p>
      ${siap ? `<form class="borang" novalidate><h2>Buat link</h2><div class="saring-b"><div><label for="l-site">Site</label><select id="l-site">${m.site.map((x, i) => `<option value="${i}">${aman(x)}</option>`).join('')}</select></div>
        <div><label for="l-dep">Departemen</label><select id="l-dep"><option value="">Dipilih responden</option>${m.departemen.map((x, i) => `<option value="${i}">${aman(x)}</option>`).join('')}</select></div>
        <div><label for="l-batas">Batas jawaban</label><input id="l-batas" type="number" min="1" max="9999" placeholder="Tanpa batas"></div></div><button class="utama">Buat link</button></form>` : '<p>Tambahkan pertanyaan dahulu sebelum membuat link.</p>'}</div>`;
    const kabar = (t) => { $('.pesan', el).textContent = t; };
    $$('[data-salin]', el).forEach((b) => (b.onclick = async () => { try { await navigator.clipboard.writeText(alamat(semua[b.dataset.salin].t)); kabar('Link tersalin.'); } catch { getSelection().selectAllChildren($('code', b.closest('li'))); kabar('Link sudah ditandai. Salin dengan Ctrl+C.'); } }));
    $$('[data-tutup]', el).forEach((b) => (b.onclick = () => { const l = semua[b.dataset.tutup]; l.buka = !l.buka; gudang.tulisLink(semua); tabLink(el, id); $(`[data-tutup="${b.dataset.tutup}"]`, el).focus(); }));
    const f = $('.borang', el);
    if (f) f.onsubmit = (e) => {
      e.preventDefault(); const dep = $('#l-dep', el).value, b = Math.max(0, Math.floor(+$('#l-batas', el).value));
      semua.push({ t: gudang.token(), q: id, site: +$('#l-site', el).value, ...(dep !== '' && { dep: +dep }), ...(b && { batas: b }), buka: true });
      gudang.tulisLink(semua); tabLink(el, id); $('.pesan', el).textContent = 'Link baru dibuat.';
    };
  };

  // ---- Tab jawaban
  const tabJawab = (el, id) => {
    const umum = DATA_UMUM.filter(([x]) => gudang.setelan(id).umum.includes(x));
    const q = gudang.ambil(id), d = gudang.data(id), m = master(), akhir = d.slice(-20).reverse();
    el.innerHTML = `<div class="lebar isi-tab"><p>${d.length} jawaban masuk. ${d.length ? 'Tabel ini menampilkan 20 yang terbaru. Nama responden tidak disimpan.' : 'Bagikan link untuk mulai mengumpulkan jawaban.'}</p>
      ${d.length ? `<div class="gulir" tabindex="0" role="region" aria-label="Tabel jawaban"><table class="jawab"><thead><tr><th>Bulan</th><th>Site</th><th>Departemen</th>${umum.map(([, l]) => `<th>${l}</th>`).join('')}${q.tanya.map((x) => `<th>${aman(x.teks)}</th>`).join('')}</tr></thead>
      <tbody>${akhir.map((r) => `<tr><td>${BULAN[r.bulan]}</td><td>${aman(m.site[r.site] ?? '-')}</td><td>${aman(m.departemen[r.dep] ?? '-')}</td>${umum.map(([u]) => `<td>${aman(r.u?.[u] ?? '-')}</td>`).join('')}${q.tanya.map((x) => `<td>${aman(r.j[x.kode] ?? '-')}</td>`).join('')}</tr>`).join('')}</tbody></table></div>` : ''}</div>`;
  };

  // ---- Builder: semua pengaturan satu kuesioner di satu tempat
  const susunan = (id) => {
    const q = gudang.ambil(id), s = gudang.setelan(id), jab = s.jabatan ? s.kelompok.reduce((a, k) => a + k.jabatan.length, 0) : 0;
    return {
      pertanyaan: ['Pertanyaan', q.khusus ? 'Standar SML' : `${q.tanya.length} pertanyaan`],
      responden: ['Data responden', s.kenal === 'id' ? 'ID dan nama' : 'Tanpa identitas'],
      jabatan: ['Jabatan', s.jabatan ? `${jab} jabatan` : 'Tidak dipakai'],
      sampling: ['Sampling', !s.target ? 'Tidak dipakai' : jab ? `Target ${s.kelompok.flatMap(targetJabatan).reduce((a, b) => a + b, 0)}` : 'Perlu jabatan'],
      ...(!q.khusus && { dashboard: ['Dashboard', `${q.blok.length} blok`] }),
    };
  };
  const tabBuilder = (el, id, minta) => {
    const kini = Object.hasOwn(susunan(id), minta ?? '') ? minta : 'pertanyaan';
    el.innerHTML = `<nav class="lebar bagian" aria-label="Bagian builder">${Object.entries(susunan(id)).map(([k, [n]]) => `<a href="#q/${aman(id)}/builder/${k}" data-bagian="${k}"${k === kini ? ' aria-current="page"' : ''}><b>${n}</b><span></span></a>`).join('')}</nav><div id="bagian"></div>`;
    const kabari = () => Object.entries(susunan(id)).forEach(([k, [, t]]) => { $(`[data-bagian="${k}"] span`, el).textContent = t; });
    const w = $('#bagian', el); kabari(); kabariBuilder = kabari;
    if (kini === 'pertanyaan') return tabTanya(w, id), null;
    const b = kini === 'dashboard' ? BAGIAN.builder : BAGIAN.setelan;
    b.buka(w, id, kini, kabari);
    return b;
  };

  const TAB = { builder: 'Builder', link: 'Link', jawaban: 'Jawaban', assessor: 'Penilaian assessor', dashboard: 'Dashboard' };
  let anak;
  LAYAR.q = {
    judul: 'Kuesioner',
    buka(el, id, tab, bagian) {
      const q = gudang.ambil(id); ubah = null; anak = null;
      if (!q) { location.replace('#daftar'); return; }
      const ada = Object.keys(TAB).filter((t) => (q.khusus ? t !== 'jawaban' : t !== 'assessor'));
      const kini = ada.includes(tab) ? tab : q.khusus ? 'dashboard' : 'builder';
      el.innerHTML = `<div class="lebar judul-q"><a href="#daftar">Semua kuesioner</a><h1>${aman(q.nama)}</h1></div>
        <nav class="tab" aria-label="Bagian kuesioner"><div class="lebar">${ada.map((t) => `<a href="#q/${aman(id)}/${t}"${t === kini ? ' aria-current="page"' : ''}>${TAB[t]}</a>`).join('')}</div></nav><div id="tab"></div>`;
      const w = $('#tab', el);
      if (kini === 'builder') anak = tabBuilder(w, id, bagian);
      if (kini === 'link') tabLink(w, id);
      if (kini === 'jawaban') tabJawab(w, id);
      if (kini === 'assessor') { anak = BAGIAN.assessor; anak.buka(w); }
      if (kini === 'dashboard') { anak = q.khusus ? BAGIAN.dashboard : BAGIAN.builder; anak.buka(w, id); }
      $('.tab [aria-current]', el).scrollIntoView({ block: 'nearest', inline: 'center' });
    },
    tutup() { anak?.tutup?.(); anak = null; },
  };
}
