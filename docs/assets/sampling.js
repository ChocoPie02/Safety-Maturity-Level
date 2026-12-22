// Pengatur sampling untuk satu kuesioner: kelompok, jabatan, rumus target, dan cara mengenali responden.
{
  const CARA = { slovin: ['Slovin', 'Galat (%)', 1, 50], sensus: ['Semua orang'], persen: ['Persentase', 'Persen (%)', 1, 100], jumlah: ['Jumlah tetap', 'Jumlah orang', 1, 99999], tanpa: ['Tanpa target'] };
  const SOAL = ['Pengawas', 'Non Pengawas'];
  // Target kelompok dibagi menurut jumlah karyawan, lalu tiap jabatan dibulatkan ke atas, seperti lembar Cal. Sampling.
  window.targetJabatan = (k) => {
    const N = k.jabatan.reduce((a, j) => a + j.n, 0), v = k.nilai / 100;
    const t = !N || k.cara === 'tanpa' ? 0 : { slovin: N / (1 + N * v * v), sensus: N, persen: N * v, jumlah: Math.min(N, k.nilai) }[k.cara];
    return k.jabatan.map((j) => (N ? Math.min(j.n, Math.ceil(bulat2((t * j.n) / N * 1e4) / 1e4)) : 0));
  };
  let el, id, s, sml;
  const catat = () => gudang.tulisSampling(id, s);
  const isi = (j) => (j.isi || 0) + gudang.hadir(id).filter((h) => h.jabatan === j.nama).length;
  const opsi = (o, v) => o.map(([k, t]) => `<option value="${k}"${k === v ? ' selected' : ''}>${t}</option>`).join('');

  const hitung = () => {
    let N = 0, T = 0, M = 0, jab = 0, penuh = 0;
    s.kelompok.forEach((k, a) => {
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
    $('.samp-ringkas', el).innerHTML = `<span><b>${T}</b> target</span><span><b>${M}</b> sudah mengisi</span><span><b>${N}</b> karyawan</span><span>${penuh} dari ${jab} jabatan terpenuhi</span>`;
  };

  const gambar = () => {
    if (!s) {
      el.innerHTML = `<div class="lebar samp"><p>Kuesioner ini belum memakai target. Semua jawaban diterima dan jabatan tidak ditanyakan.</p><button type="button" class="utama" data-mulai>Atur sampling</button></div>`;
      $('[data-mulai]', el).onclick = () => { s = { kenal: 'pilih', kelompok: ['Pekerja', 'Pengawas', 'Staff', 'Management'].map((nama) => ({ nama, cara: 'slovin', nilai: 5, jabatan: [] })) }; catat(); gambar(); };
      return;
    }
    el.innerHTML = `<div class="lebar samp"><p class="samp-ringkas"></p>
      <p>Jawaban di atas target tetap diterima selama link terbuka.${sml ? ' Kelompok menentukan pertanyaan yang muncul: 17 butir Pengawas atau 13 butir Non Pengawas.' : ''}</p>
      <fieldset><legend>Cara mengenali responden</legend>
        <label class="pilih"><input type="radio" name="kenal" value="id"${s.kenal === 'id' ? ' checked' : ''}><span><b>ID dan nama.</b> Dicocokkan dengan daftar karyawan. Jabatan terisi otomatis dan satu orang hanya bisa mengisi sekali.</span></label>
        <label class="pilih"><input type="radio" name="kenal" value="pilih"${s.kenal === 'pilih' ? ' checked' : ''}><span><b>Tanpa identitas.</b> Responden memilih jabatannya sendiri. Pengisian ganda tidak bisa dicegah sepenuhnya.</span></label></fieldset>
      <h2>Kelompok dan jabatan</h2>
      ${s.kelompok.map((k, a) => { const c = CARA[k.cara], kunci = k.jabatan.some((j) => isi(j)); return `<section class="kel" aria-label="Kelompok ${aman(k.nama)}"><div class="kel-atas">
        <div><label for="kn${a}">Kelompok</label><input id="kn${a}" data-u="nama" data-a="${a}" maxlength="40" value="${aman(k.nama)}"></div>
        <div><label for="kc${a}">Cara menghitung</label><select id="kc${a}" data-u="cara" data-a="${a}">${opsi(Object.entries(CARA).map(([x, y]) => [x, y[0]]), k.cara)}</select></div>
        ${c[1] ? `<div><label for="kv${a}">${c[1]}</label><input id="kv${a}" type="number" min="${c[2]}" max="${c[3]}" data-u="nilai" data-a="${a}" value="${k.nilai}"></div>` : '<div></div>'}
        ${sml ? `<div><label for="ks${a}">Pertanyaan</label><select id="ks${a}" data-u="soal" data-a="${a}">${opsi(SOAL.map((x) => [x, x]), k.soal)}</select></div>` : '<div></div>'}
        <div class="alat"><button type="button" data-naik="${a}"${a ? '' : ' disabled'}>Naik</button><button type="button" data-hapus-k="${a}"${kunci ? ' disabled title="Sudah ada jawaban"' : ''}>Hapus</button></div></div>
        ${k.jabatan.length ? '<div class="jab kepala-jab" aria-hidden="true"><span>Jabatan</span><span>Karyawan</span><span>Target</span><span>Sudah mengisi</span></div>' : ''}
        ${k.jabatan.map((j, b) => `<div class="jab" data-j="${a}-${b}"><input aria-label="Nama jabatan" data-u="jnama" data-a="${a}" data-b="${b}" maxlength="40" value="${aman(j.nama)}"${isi(j) ? ' readonly' : ''}>
          <input aria-label="Jumlah karyawan ${aman(j.nama)}" type="number" min="0" max="99999" data-u="n" data-a="${a}" data-b="${b}" value="${j.n}"><output aria-label="Target"></output><div class="capai"></div>
          <div class="alat"><button type="button" data-hapus-j="${a}-${b}"${isi(j) ? ' disabled title="Sudah ada jawaban"' : ''}>Hapus</button></div></div>`).join('')}
        <div class="kel-bawah"><div class="alat"><button type="button" data-tambah-j="${a}">Tambah jabatan</button></div><span data-jumlah="${a}"></span></div></section>`; }).join('')}
      <div class="baris-tombol kiri"><button type="button" class="kedua" data-tambah-k>Tambah kelompok</button><button type="button" class="kedua" data-tanpa>Matikan sampling</button></div>
      <p class="kecil">Kelompok dan jabatan yang sudah punya jawaban tidak bisa dihapus. Perubahan langsung tersimpan.</p></div>`;
    hitung();
  };
  const lagi = (sel) => { catat(); gambar(); $(sel, el)?.focus(); };

  const klik = (e) => {
    const t = e.target.closest('button'); if (!t || !s) return; const D = t.dataset;
    if (D.naik) { const a = +D.naik; s.kelompok.splice(a - 1, 0, s.kelompok.splice(a, 1)[0]); lagi(`#kn${a - 1}`); }
    if (D.hapusK) { s.kelompok.splice(+D.hapusK, 1); lagi('[data-tambah-k]'); }
    if (D.hapusJ) { const [a, b] = D.hapusJ.split('-').map(Number); s.kelompok[a].jabatan.splice(b, 1); lagi(`[data-tambah-j="${a}"]`); }
    if (D.tambahJ) { const a = +D.tambahJ, j = s.kelompok[a].jabatan; j.push({ nama: '', n: 0 }); lagi(`[data-j="${a}-${j.length - 1}"] input`); }
    if ('tambahK' in D) { s.kelompok.push({ nama: 'Kelompok baru', cara: 'slovin', nilai: 5, soal: 'Non Pengawas', jabatan: [] }); lagi(`#kn${s.kelompok.length - 1}`); }
    if ('tanpa' in D) { s = null; simpan.tulis('samp-' + id, false); gambar(); }
  };
  const ubah = (e) => {
    const x = e.target, D = x.dataset; if (!s) return;
    if (x.name === 'kenal') { s.kenal = x.value; catat(); return; }
    const k = s.kelompok[D.a]; if (!D.u) return;
    const angkaAman = () => Math.max(+x.min, Math.min(+x.max, Math.floor(+x.value) || 0));
    if (D.u === 'jnama') k.jabatan[D.b].nama = x.value.trim(); else if (D.u === 'n') k.jabatan[D.b].n = angkaAman(); else if (D.u === 'nilai') k.nilai = angkaAman(); else k[D.u] = x.value;
    if (D.u === 'cara') { k.nilai = { slovin: 5, persen: 50, jumlah: 10 }[x.value] ?? k.nilai; return lagi(`#kc${D.a}`); }
    catat(); hitung();
  };
  BAGIAN.sampling = {
    buka(e, q) { el = e; id = q; sml = !!gudang.ambil(q).khusus; s = structuredClone(gudang.sampling(q)) || null; gambar(); el.addEventListener('click', klik); el.addEventListener('input', ubah); },
  };
}
