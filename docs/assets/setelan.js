// Pengaturan tambahan di Builder tiap kuesioner: data responden, jabatan, dan sampling. Masing-masing bisa dipasang atau dilepas.
{
  const CARA = { slovin: ['Slovin', 'Galat (%)', 1, 50], sensus: ['Semua orang'], persen: ['Persentase', 'Persen (%)', 1, 100], jumlah: ['Jumlah tetap', 'Jumlah orang', 1, 99999], tanpa: ['Tanpa target'] };
  const SOAL = ['Pengawas', 'Non Pengawas'];
  const KELOMPOK = () => ['Pekerja', 'Pengawas', 'Staff', 'Management'].map((nama) => ({ nama, cara: 'slovin', nilai: 5, soal: 'Non Pengawas', jabatan: [] }));
  // Target kelompok dibagi menurut jumlah karyawan, lalu tiap jabatan dibulatkan ke atas, seperti lembar Cal. Sampling.
  window.targetJabatan = (k) => {
    const N = k.jabatan.reduce((a, j) => a + j.n, 0), v = k.nilai / 100;
    const t = !N || k.cara === 'tanpa' ? 0 : { slovin: N / (1 + N * v * v), sensus: N, persen: N * v, jumlah: Math.min(N, k.nilai) }[k.cara];
    return k.jabatan.map((j) => (N ? Math.min(j.n, Math.ceil(bulat2((t * j.n) / N * 1e4) / 1e4)) : 0));
  };
  let el, id, s, sml, bagian, kabari;
  const catat = () => { gudang.tulisSetelan(id, s); kabari(); };
  const isi = (j) => (j.isi || 0) + gudang.hadir(id).filter((h) => h.jabatan === j.nama).length;
  const opsi = (o, v) => o.map(([k, t]) => `<option value="${aman(k)}"${String(k) === String(v) ? ' selected' : ''}>${aman(t)}</option>`).join('');
  const saklar = (k, teks) => `<label class="pilih saklar"><input type="checkbox" data-saklar="${k}"${s[k] ? ' checked' : ''}><span><b>${teks}</b></span></label>`;
  const adaJabatan = () => s.kelompok.some((k) => k.jabatan.length);

  const layar = {
    responden: () => `<h2>Data responden</h2>
      <fieldset><legend>Cara mengenali responden</legend>
        <label class="pilih"><input type="radio" name="kenal" value="id"${s.kenal === 'id' ? ' checked' : ''}><span><b>ID dan nama.</b> Dicocokkan dengan daftar karyawan. Jabatan terisi otomatis dan satu orang hanya bisa mengisi sekali.</span></label>
        <label class="pilih"><input type="radio" name="kenal" value="tanpa"${s.kenal === 'tanpa' ? ' checked' : ''}><span><b>Tanpa identitas.</b> Pengisian ganda tidak bisa dicegah sepenuhnya.</span></label></fieldset>
      <fieldset><legend>Data umum yang ditanyakan</legend>
        ${DATA_UMUM.map(([k, l, o]) => `<label class="pilih"><input type="checkbox" data-umum="${k}"${s.umum.includes(k) ? ' checked' : ''}><span><b>${l}.</b> ${aman(o.slice(0, 3).join(', '))}${o.length > 3 ? ', dan seterusnya' : ''}</span></label>`).join('')}</fieldset>`,

    jabatan() {
      const sumber = Object.entries(gudang.semua()).filter(([x]) => x !== id && gudang.setelan(x).kelompok.some((k) => k.jabatan.length));
      return `<h2>Jabatan</h2>${saklar('jabatan', 'Pakai jabatan di kuesioner ini')}
      ${!s.jabatan ? '<p>Jabatan tidak ditanyakan dan hasil tidak dikelompokkan menurut jabatan.</p>' : `
      <p>Daftar ini hanya berlaku untuk kuesioner ini.${sml ? ' Kelompok menentukan pertanyaan yang muncul: 17 butir Pengawas atau 13 butir Non Pengawas.' : ''}</p>
      ${!adaJabatan() && sumber.length ? `<div class="salin"><div><label for="salin">Mulai dari kuesioner lain</label><select id="salin">${opsi(sumber.map(([x, q]) => [x, q.nama]))}</select></div><button type="button" class="kedua" data-salin>Salin jabatan</button></div>` : ''}
      ${s.kelompok.map((k, a) => { const kunci = k.jabatan.some(isi); return `<section class="kel" aria-label="Kelompok ${aman(k.nama)}"><div class="kel-atas">
        <div><label for="kn${a}">Kelompok</label><input id="kn${a}" data-u="nama" data-a="${a}" maxlength="40" value="${aman(k.nama)}"></div>
        ${sml ? `<div><label for="ks${a}">Pertanyaan</label><select id="ks${a}" data-u="soal" data-a="${a}">${opsi(SOAL.map((x) => [x, x]), k.soal)}</select></div>` : ''}
        <div class="alat"><button type="button" data-naik="${a}"${a ? '' : ' disabled'}>Naik</button><button type="button" data-hapus-k="${a}"${kunci ? ' disabled title="Sudah ada jawaban"' : ''}>Hapus kelompok</button></div></div>
        ${k.jabatan.map((j, b) => `<div class="jab atur-jab" data-j="${a}-${b}"><input aria-label="Nama jabatan" data-u="jnama" data-a="${a}" data-b="${b}" maxlength="40" value="${aman(j.nama)}"${isi(j) ? ' readonly' : ''}>
          <select aria-label="Kelompok untuk ${aman(j.nama)}" data-u="pindah" data-a="${a}" data-b="${b}">${opsi(s.kelompok.map((x, i) => [i, x.nama]), a)}</select>
          <div class="alat"><button type="button" data-hapus-j="${a}-${b}"${isi(j) ? ' disabled title="Sudah ada jawaban"' : ''}>Hapus</button></div></div>`).join('')}
        <div class="kel-bawah"><div class="alat"><button type="button" data-tambah-j="${a}">Tambah jabatan</button></div></div></section>`; }).join('')}
      <button type="button" class="kedua" data-tambah-k>Tambah kelompok</button>
      <p class="kecil">Kelompok dan jabatan yang sudah punya jawaban tidak bisa dihapus.</p>`}`;
    },

    sampling: () => `<h2>Sampling</h2>${saklar('target', 'Pakai target jumlah responden')}
      ${!s.target ? '<p>Semua jawaban diterima tanpa target.</p>' : !s.jabatan || !adaJabatan() ? `<p>Target dihitung per jabatan, dan kuesioner ini belum punya jabatan.</p><a class="utama" href="#q/${aman(id)}/builder/jabatan">Atur jabatan</a>` : `
      <p class="samp-ringkas"></p><p>Jawaban di atas target tetap diterima selama link terbuka.</p>
      ${s.kelompok.map((k, a) => { const c = CARA[k.cara]; return !k.jabatan.length ? '' : `<section class="kel" aria-label="Kelompok ${aman(k.nama)}"><div class="kel-atas"><h3>${aman(k.nama)}</h3>
        <div><label for="kc${a}">Cara menghitung</label><select id="kc${a}" data-u="cara" data-a="${a}">${opsi(Object.entries(CARA).map(([x, y]) => [x, y[0]]), k.cara)}</select></div>
        ${c[1] ? `<div><label for="kv${a}">${c[1]}</label><input id="kv${a}" type="number" min="${c[2]}" max="${c[3]}" data-u="nilai" data-a="${a}" value="${k.nilai}"></div>` : ''}</div>
        <div class="jab kepala-jab" aria-hidden="true"><span>Jabatan</span><span>Karyawan</span><span>Target</span><span>Sudah mengisi</span></div>
        ${k.jabatan.map((j, b) => `<div class="jab" data-j="${a}-${b}"><span>${aman(j.nama || 'Belum diberi nama')}</span>
          <input aria-label="Jumlah karyawan ${aman(j.nama)}" type="number" min="0" max="99999" data-u="n" data-a="${a}" data-b="${b}" value="${j.n}"><output aria-label="Target"></output><div class="capai"></div></div>`).join('')}
        <div class="kel-bawah"><span data-jumlah="${a}"></span></div></section>`; }).join('')}`}`,
  };

  const hitung = () => {
    if (!$('.samp-ringkas', el)) return;
    let N = 0, T = 0, M = 0, jab = 0, penuh = 0;
    s.kelompok.forEach((k, a) => {
      if (!k.jabatan.length) return;
      const t = targetJabatan(k); let kt = 0, kn = 0;
      k.jabatan.forEach((j, b) => {
        const n = isi(j), baris = $(`[data-j="${a}-${b}"]`, el), c = $('.capai', baris); kt += t[b]; kn += j.n; M += n;
        if (t[b]) { jab++; if (n >= t[b]) penuh++; }
        $('output', baris).textContent = k.cara === 'tanpa' ? '-' : t[b];
        c.classList.toggle('penuh', !!t[b] && n >= t[b]);
        c.innerHTML = `<span class="jalur"><i style="width:${t[b] ? Math.min(100, (n / t[b]) * 100) : 0}%"></i></span><span>${n}${t[b] ? (n >= t[b] ? ', terpenuhi' : ` dari ${t[b]}`) : ''}</span>`;
      });
      N += kn; T += kt; $(`[data-jumlah="${a}"]`, el).textContent = `${kn} karyawan${k.cara === 'tanpa' ? ', tanpa target' : `, target ${kt}`}`;
    });
    const nama = s.kelompok.flatMap((k) => k.jabatan.map((j) => j.nama)), luar = gudang.hadir(id).filter((h) => !nama.includes(h.jabatan)).length;
    $('.samp-ringkas', el).innerHTML = `<span><b>${T}</b> target</span><span><b>${M}</b> sudah mengisi</span><span><b>${N}</b> karyawan</span><span>${penuh} dari ${jab} jabatan terpenuhi</span>${luar ? `<span>${luar} pengisi dari jabatan di luar daftar</span>` : ''}`;
  };
  const gambar = () => { el.innerHTML = `<div class="lebar samp">${layar[bagian]()}</div>`; hitung(); };
  const lagi = (sel) => { catat(); gambar(); $(sel, el)?.focus(); };

  const klik = (e) => {
    const t = e.target.closest('button'); if (!t) return; const D = t.dataset;
    if (D.naik) { const a = +D.naik; s.kelompok.splice(a - 1, 0, s.kelompok.splice(a, 1)[0]); lagi(`#kn${a - 1}`); }
    if (D.hapusK) { s.kelompok.splice(+D.hapusK, 1); lagi('[data-tambah-k]'); }
    if (D.hapusJ) { const [a, b] = D.hapusJ.split('-').map(Number); s.kelompok[a].jabatan.splice(b, 1); lagi(`[data-tambah-j="${a}"]`); }
    if (D.tambahJ) { const a = +D.tambahJ, j = s.kelompok[a].jabatan; j.push({ nama: '', n: 0 }); lagi(`[data-j="${a}-${j.length - 1}"] input`); }
    if ('tambahK' in D) { s.kelompok.push({ ...KELOMPOK()[0], nama: 'Kelompok baru' }); lagi(`#kn${s.kelompok.length - 1}`); }
    if ('salin' in D) { s.kelompok = gudang.setelan($('#salin', el).value).kelompok.map((k) => ({ ...k, jabatan: k.jabatan.map(({ nama, n }) => ({ nama, n })) })); lagi('#kn0'); }
  };
  const ubah = (e) => {
    const x = e.target, D = x.dataset;
    if (x.name === 'kenal') { s.kenal = x.value; return catat(); }
    if (D.umum) { s.umum = DATA_UMUM.map(([k]) => k).filter((k) => (k === D.umum ? x.checked : s.umum.includes(k))); return catat(); }
    if (D.saklar) {
      s[D.saklar] = x.checked;
      if (s.jabatan && !s.kelompok.length) s.kelompok = KELOMPOK();
      return lagi(`[data-saklar="${D.saklar}"]`);
    }
    const k = s.kelompok[D.a]; if (!D.u) return;
    if (D.u === 'pindah') { const j = s.kelompok[x.value].jabatan; j.push(k.jabatan.splice(D.b, 1)[0]); return lagi(`[data-j="${x.value}-${j.length - 1}"] select`); }
    const angkaAman = () => Math.max(+x.min, Math.min(+x.max, Math.floor(+x.value) || 0));
    if (D.u === 'jnama') k.jabatan[D.b].nama = x.value.trim(); else if (D.u === 'n') k.jabatan[D.b].n = angkaAman(); else if (D.u === 'nilai') k.nilai = angkaAman(); else k[D.u] = x.value;
    if (D.u === 'cara') { k.nilai = { slovin: 5, persen: 50, jumlah: 10 }[x.value] ?? k.nilai; return lagi(`#kc${D.a}`); }
    catat(); hitung();
  };
  BAGIAN.setelan = {
    buka(e, q, nama, fn) { el = e; id = q; bagian = nama; kabari = fn; sml = !!gudang.ambil(q).khusus; s = structuredClone(gudang.setelan(q)); gambar(); el.addEventListener('click', klik); el.addEventListener('input', ubah); },
  };
}
