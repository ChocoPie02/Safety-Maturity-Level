// Pengalih layar. Hanya #k/<link> yang terbuka untuk umum; layar lain meminta login.
{
  const PUBLIK = ['k', 'masuk'];
  let kini;
  const buka = () => {
    const [h, a, b, c] = location.hash.slice(1).split('/');
    let nama = Object.hasOwn(LAYAR, h) ? h : 'daftar';
    if (!PUBLIK.includes(nama) && !sesi.masuk()) nama = 'masuk';
    kini?.tutup?.(); kini = LAYAR[nama];
    document.body.dataset.layar = nama; document.body.classList.toggle('publik', PUBLIK.includes(nama));
    document.title = nama === 'k' ? 'Kuesioner' : `${kini.judul} - contoh tampilan HSE Insight`;
    $$('.atas nav a').forEach((x) => (x.hash === '#' + nama || (nama === 'q' && x.hash === '#daftar') ? x.setAttribute('aria-current', 'page') : x.removeAttribute('aria-current')));
    kini.buka($('#isi'), a, b, c); scrollTo(0, 0);
  };
  $('#keluar').onclick = () => { sesi.atur(false); location.hash === '#masuk' ? buka() : (location.hash = 'masuk'); };
  addEventListener('hashchange', buka);
  namai(); buka();
}
