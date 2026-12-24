// Uji beban: node tests/beban/kirim.mjs <alamat link kuesioner tanpa identitas> [jumlah responden] [rentang detik]
// Hanya untuk aplikasi uji dengan data contoh, karena jawabannya benar-benar tersimpan.
const [alamat, jumlah = 200, detik = 30] = process.argv.slice(2);
const tidur = (ms) => new Promise((r) => setTimeout(r, ms));
const lama = { buka: [], kirim: [] };
const hasil = {};

const responden = async (i) => {
    await tidur((i / jumlah) * detik * 1000);
    let t = performance.now();
    const html = await (await fetch(alamat)).text();
    lama.buka.push(performance.now() - t);
    const { data } = JSON.parse(html.match(/id="data-isi">(.*?)<\/script>/s)[1]);
    const jawab = Object.fromEntries(data.tanya.map((q) => [q.kunci, { skala: String((i % 5) + 1), ganda: ['video'], ya_tidak: 'ya' }[q.jenis]]).filter(([, j]) => j));
    t = performance.now();
    const r = await fetch(alamat, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify({ kirim: crypto.randomUUID(), jawab }) });
    lama.kirim.push(performance.now() - t);
    hasil[r.status] = (hasil[r.status] ?? 0) + 1;
};

await Promise.all(Array.from({ length: +jumlah }, (_, i) => responden(i).catch((e) => { hasil[e.message] = (hasil[e.message] ?? 0) + 1; })));
const bagian = (x, p) => Math.round(x.sort((a, b) => a - b)[Math.min(x.length - 1, Math.floor(x.length * p))]);
console.log('Hasil', hasil);
for (const [k, x] of Object.entries(lama)) console.log(`${k}: tengah ${bagian(x, .5)} ms, 95% di bawah ${bagian(x, .95)} ms, terlama ${bagian(x, 1)} ms`);
process.exit(hasil[200] === +jumlah ? 0 : 1);
