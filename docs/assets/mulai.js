// Halaman depan dan pengalih layar berdasarkan alamat (#kuesioner, #assessor, #dashboard).
{
  LAYAR.beranda = {
    judul: 'Contoh tampilan',
    buka(el) {
      el.innerHTML = `<section class="depan"><div class="lebar">
        <h1>Tiga layar untuk tiga pekerjaan</h1>
        <p>Coba setiap layar, lalu beri tahu apa yang ingin diubah. Kuesioner dan assessor paling pas dibuka dari HP.</p>
        <ul class="pintu">
          <li><a href="#kuesioner"><strong>Kuesioner</strong><span>Untuk pekerja, di HP, tanpa akun. Kode contoh: 7K4-QM2.</span></a></li>
          <li><a href="#assessor"><strong>Assessor</strong><span>Untuk penilai di lapangan. Rubrik, catatan, dan foto dalam satu layar.</span></a></li>
          <li><a href="#dashboard"><strong>Dashboard</strong><span>Untuk manajemen. Posisi skor, titik lemah, dan prioritas perbaikan.</span></a></li>
        </ul></div></section>`;
    },
  };
  let kini;
  const buka = () => {
    const nama = LAYAR[location.hash.slice(1)] ? location.hash.slice(1) : 'beranda';
    kini?.tutup?.(); kini = LAYAR[nama];
    document.body.dataset.layar = nama;
    document.title = nama === 'beranda' ? 'Contoh tampilan aplikasi SML' : `${kini.judul} - Contoh tampilan aplikasi SML`;
    $$('.atas nav a').forEach((a) => (a.hash === '#' + nama ? a.setAttribute('aria-current', 'page') : a.removeAttribute('aria-current')));
    kini.buka($('#isi')); scrollTo(0, 0);
  };
  addEventListener('hashchange', buka);
  buka();
}
