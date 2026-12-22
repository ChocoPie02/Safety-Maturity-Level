// Halaman depan dan pengalih layar berdasarkan alamat (#kuesioner/training, #dashboard, #builder, ...).
{
  LAYAR.beranda = {
    judul: 'Contoh tampilan',
    buka(el) {
      const link = (h, n, t) => `<li><a href="#${h}"><strong>${n}</strong><span>${t}</span></a></li>`;
      el.innerHTML = `<section class="depan"><div class="lebar">
        <h1>Satu aplikasi untuk semua kuesioner HSE</h1>
        <p>Coba setiap layar, lalu beri tahu apa yang ingin diubah. Di aplikasi jadi, responden hanya melihat kuesionernya, dan layar lain terbuka setelah login.</p>
        <div class="pintu">
          <section><h2>Responden</h2><ul>${link('kuesioner/sml', 'Kuesioner SML', 'Link untuk satu site')}${link('kuesioner/training', 'Evaluasi training', 'Link untuk satu site dan departemen')}</ul></section>
          <section><h2>Tim HSE</h2><ul>${link('assessor', 'Penilaian assessor', 'Rubrik, catatan, dan foto')}${link('dashboard', 'Dashboard SML', 'Skor, titik lemah, dan prioritas')}</ul></section>
          <section><h2>Admin</h2><ul>${link('builder', 'Dashboard builder', 'Susun dashboard dari blok')}${link('pengaturan', 'Pengaturan', 'Nama aplikasi, site, dan departemen')}</ul></section>
        </div></div></section>`;
    },
  };
  let kini;
  const buka = () => {
    const [h, sub] = location.hash.slice(1).split('/'), nama = Object.hasOwn(LAYAR, h) ? h : 'beranda';
    kini?.tutup?.(); kini = LAYAR[nama];
    document.body.dataset.layar = nama;
    document.title = nama === 'beranda' ? 'Contoh tampilan HSE Insight' : `${kini.judul} - Contoh tampilan HSE Insight`;
    $$('.atas nav a').forEach((a) => (a.hash === '#' + nama ? a.setAttribute('aria-current', 'page') : a.removeAttribute('aria-current')));
    kini.buka($('#isi'), sub); scrollTo(0, 0);
  };
  addEventListener('hashchange', buka);
  namai(); buka();
}
