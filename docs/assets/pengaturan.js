// Pengaturan: nama aplikasi, site, dan departemen. Satu perubahan berlaku di kuesioner dan dashboard.
{
  let el, m;
  const daftar = (k, judul, satu) => `<fieldset><legend>${judul}</legend>${m[k].map((x, i) => `<label class="sr" for="${k}${i}">${satu} ${i + 1}</label><input id="${k}${i}" data-k="${k}" data-i="${i}" maxlength="40" value="${aman(x)}">`).join('')}
    <button type="button" class="kedua" data-tambah="${k}">Tambah ${satu.toLowerCase()}</button></fieldset>`;
  const gambar = () => {
    el.innerHTML = `<div class="lebar atur"><h1>Pengaturan</h1><p>Ubah nama di sini, lalu buka kuesioner atau dashboard builder. Nama barunya langsung dipakai di sana.</p>
      <form novalidate><label for="nama">Nama aplikasi</label><input id="nama" maxlength="24" value="${aman(m.nama)}">
      <div class="dua-daftar">${daftar('site', 'Site', 'Site')}${daftar('departemen', 'Departemen', 'Departemen')}</div>
      <p class="pesan" role="status"></p><div class="baris-tombol kiri"><button class="utama">Simpan perubahan</button><button type="button" class="kedua" data-awal>Kembalikan nama awal</button></div></form></div>`;
    const ambil = () => { m.nama = $('#nama', el).value.trim(); $$('[data-k]', el).forEach((x) => { m[x.dataset.k][x.dataset.i] = x.value.trim(); }); };
    $$('[data-tambah]', el).forEach((b) => b.addEventListener('click', () => { ambil(); const k = b.dataset.tambah; m[k].push(''); gambar(); $(`#${k}${m[k].length - 1}`, el).focus(); }));
    $('[data-awal]', el).addEventListener('click', () => { simpan.hapus('master'); m = structuredClone(MASTER); namai(); gambar(); $('.pesan', el).textContent = 'Nama awal dikembalikan.'; });
    $('form', el).addEventListener('submit', (e) => {
      e.preventDefault(); ambil();
      const kosong = !m.nama ? $('#nama', el) : $$('[data-k]', el).find((x) => !x.value.trim());
      $('.pesan', el).classList.toggle('ok', !kosong);
      if (kosong) { $('.pesan', el).textContent = 'Isi nama yang masih kosong.'; kosong.focus(); return; }
      simpan.tulis('master', m); namai(); $('.pesan', el).textContent = 'Perubahan tersimpan.';
    });
  };
  window.namai = () => { $('.merek span').textContent = simpan.baca('master', MASTER).nama; };
  LAYAR.pengaturan = { judul: 'Pengaturan', buka(e) { el = e; m = structuredClone(simpan.baca('master', MASTER)); gambar(); } };
}
