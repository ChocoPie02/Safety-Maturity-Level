// Mengunduh dan mencetak QR dari kotak dialog di halaman Link.
const gambar = async (kotak) => {
    const svg = kotak.querySelector('svg').cloneNode(true);
    svg.setAttribute('width', 1000); svg.setAttribute('height', 1000);
    svg.querySelectorAll('path').forEach((p) => p.setAttribute('fill', '#000'));
    const img = new Image();
    img.src = `data:image/svg+xml;charset=utf-8,${encodeURIComponent(new XMLSerializer().serializeToString(svg))}`;
    await img.decode();
    const c = Object.assign(document.createElement('canvas'), { width: 1200, height: 1420 });
    const g = c.getContext('2d');
    g.fillStyle = '#fff'; g.fillRect(0, 0, c.width, c.height);
    g.drawImage(img, 100, 60, 1000, 1000);
    g.fillStyle = '#14262a'; g.textAlign = 'center';
    const tulis = (t, y, ukuran, tebal) => { do { g.font = `${tebal} ${ukuran}px Barlow, sans-serif`; ukuran -= 2; } while (g.measureText(t).width > 1100 && ukuran > 20); g.fillText(t, 600, y); };
    tulis(kotak.dataset.judul, 1170, 64, 600);
    tulis(kotak.dataset.tempat, 1250, 48, 500);
    tulis('Arahkan kamera HP ke kotak di atas untuk mengisi', 1340, 40, 400);
    return c;
};

document.addEventListener('click', async (e) => {
    const t = e.target.closest('[data-qr-unduh], [data-qr-cetak]');
    if (!t) return;
    const kotak = t.closest('[data-qr]');
    const c = await gambar(kotak);
    if ('qrUnduh' in t.dataset) {
        const nama = `QR ${kotak.dataset.judul} - ${kotak.dataset.tempat}`.replace(/[^\p{L}\p{N} ,-]/gu, '').slice(0, 120);
        Object.assign(document.createElement('a'), { href: c.toDataURL('image/png'), download: `${nama}.png` }).click();
        return;
    }
    const f = Object.assign(document.createElement('iframe'), { className: 'b-cetak', title: 'Cetak QR' });
    document.body.append(f);
    const img = Object.assign(f.contentDocument.createElement('img'), { src: c.toDataURL('image/png'), style: 'width:120mm;display:block;margin:20mm auto' });
    f.contentDocument.body.append(img);
    await img.decode();
    f.contentWindow.onafterprint = () => f.remove();
    f.contentWindow.print();
});
