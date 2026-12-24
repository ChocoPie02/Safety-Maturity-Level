// Layar responden: satu pertanyaan per layar. Jawaban disimpan di HP sampai dikirim,
// jadi hanya membuka dan mengirim yang memerlukan sinyal.
const { data, alamat } = JSON.parse(document.getElementById('data-isi').textContent);
const el = document.getElementById('isi');
const $ = (s) => el.querySelector(s);
const $$ = (s) => [...el.querySelectorAll(s)];
const aman = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => `&#${c.charCodeAt(0)};`);
const tangga = (n) => `<svg class="tangga" viewBox="0 0 40 26" aria-hidden="true">${[1, 2, 3, 4, 5]
    .map((i) => `<rect x="${(i - 1) * 8}" y="${26 - i * 5}" width="7" height="${i * 5}" class="${i <= n ? 'isi' : ''}"/>`).join('')}</svg>`;

const KUNCI = `isi-${alamat.kunci}`;
const UMUR = 7 * 24 * 3600 * 1000;
const simpan = {
    baca(k) { try { return JSON.parse(localStorage.getItem(k)); } catch { return null; } },
    tulis(k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch { /* penyimpanan ditolak: tetap berjalan sampai halaman ditutup */ } },
    hapus(k) { try { localStorage.removeItem(k); } catch { /* idem */ } },
};
const acak = () => crypto.randomUUID?.() ?? '10000000-1000-4000-8000-100000000000'.replace(/[018]/g, (c) => (c ^ (crypto.getRandomValues(new Uint8Array(1))[0] & (15 >> (c / 4)))).toString(16));
const awal = () => ({ langkah: 'buka', kini: null, umum: {}, jawab: {}, kirim: acak(), waktu: Date.now() });

let L = data;
let s = simpan.baca(KUNCI);
if (!s || Date.now() - s.waktu > UMUR) s = awal();
let pindah;
let sibuk = false;

const berpilihan = (q) => q.pilihan.length > 0;
const terisi = (j) => j !== undefined && j !== null && j !== '' && !(Array.isArray(j) && !j.length);
const kelompok = () => L.jabatan.find((j) => j.kunci === s.jabatan)?.kelompok ?? null;

/** Aturan yang sama dengan Susunan::yangMuncul di server. */
const tanya = () => {
    const muncul = new Map();
    for (const q of L.tanya) {
        const cocokKelompok = !L.jabatan.length || q.kelompok.every((k) => k.includes(kelompok()));
        const j = q.syarat && muncul.has(q.syarat.kunci) ? [s.jawab[q.syarat.kunci] ?? []].flat().map(String) : [];
        if (cocokKelompok && (!q.syarat || j.some((x) => q.syarat.nilai.includes(x)))) muncul.set(q.kunci, q);
    }
    return [...muncul.values()];
};
/** Jawaban lama yang tidak sah lagi setelah kuesioner diubah dianggap belum diisi. */
const sah = (q) => {
    const j = s.jawab[q.kunci];
    if (!terisi(j)) return !q.wajib;
    if (berpilihan(q)) return [j].flat().every((x) => q.pilihan.some((p) => p.nilai === String(x)));
    return !salah(q, j);
};
const salah = (q, j) => {
    if (!terisi(j)) return q.wajib ? 'Isi jawaban dahulu.' : '';
    if (q.jenis === 'angka') {
        if (!/^-?\d{1,12}(\.\d{1,4})?$/.test(j)) return 'Tulis angka saja, misalnya 12 atau 7,5.';
        if (q.min !== null && +j < +q.min) return `Angka paling kecil ${q.min}.`;
        if (q.maks !== null && +j > +q.maks) return `Angka paling besar ${q.maks}.`;
    }
    if (q.jenis === 'tanggal' && !/^\d{4}-\d\d-\d\d$/.test(j)) return 'Pilih tanggal yang benar.';
    return '';
};
const tulisan = (q) => {
    const j = s.jawab[q.kunci];
    if (!terisi(j)) return q.wajib ? 'Belum dijawab' : 'Tidak diisi';
    if (berpilihan(q)) return [j].flat().map((x) => q.pilihan.find((p) => p.nilai === String(x))?.label ?? '').join(', ');
    if (q.jenis === 'tanggal') return j.split('-').reverse().join('-');
    return q.jenis === 'angka' ? String(j).replace('.', ',') : j;
};

/** Data umum yang ditanyakan: [kunci, label, [[nilai, tulisan]]] */
const umum = () => [
    ...(L.jabatan.length && !(L.kenal && s.jabatanTetap) ? [['jabatan', 'Jabatan', L.jabatan.map((j) => [j.kunci, j.nama])]] : []),
    ...(L.departemen.length ? [['departemen', 'Departemen', L.departemen.map((d) => [String(d.id), d.nama])]] : []),
    ...L.umum.map((u) => [`u-${u.kunci}`, u.label, u.pilihan.map((p) => [p, p])]),
];
const nilaiUmum = (k) => (k === 'jabatan' ? s.jabatan : k === 'departemen' ? s.departemen : s.umum[k.slice(2)]) ?? '';
const umumLengkap = () => umum().every(([k, , o]) => o.some(([n]) => n === nilaiUmum(k)));

const catat = () => { s.waktu = Date.now(); simpan.tulis(KUNCI, s); };
const ke = (langkah, kini = s.kini) => {
    clearTimeout(pindah);
    s.langkah = langkah; s.kini = kini;
    if (langkah === 'tanya') s.mulai ??= Date.now();
    catat(); gambar();
    const h = $('h1'); if (h) { h.tabIndex = -1; h.focus({ preventScroll: true }); }
    scrollTo(0, 0);
};
const setelahKenal = () => (umum().length && !umumLengkap() ? ke('umum') : ke('tanya', tanya()[0]?.kunci));

const isian = (q) => {
    const j = s.jawab[q.kunci];
    if (q.jenis === 'ganda') {
        return `<fieldset class="skala"><legend class="sr">Boleh pilih lebih dari satu</legend>${q.pilihan.map((p) => `<label><input type="checkbox" value="${aman(p.nilai)}"${(j ?? []).includes(p.nilai) ? ' checked' : ''}><span>${aman(p.label)}</span></label>`).join('')}</fieldset>`;
    }
    if (berpilihan(q)) {
        return `<div class="skala" role="radiogroup" aria-labelledby="teks-tanya">${q.pilihan.map((p, i) => `<button type="button" role="radio" aria-checked="${j === p.nilai}" data-n="${aman(p.nilai)}">${q.jenis === 'skala' ? tangga(i + 1) : ''}<span>${aman(p.label)}</span></button>`).join('')}</div>`;
    }
    const kosong = q.wajib ? '' : ' placeholder="Boleh dikosongkan"';
    if (q.jenis === 'paragraf') return `<textarea id="jawab" aria-labelledby="teks-tanya" rows="6" maxlength="2000"${kosong}>${aman(j)}</textarea>`;
    if (q.jenis === 'tanggal') return `<input id="jawab" aria-labelledby="teks-tanya" type="date" value="${aman(j)}">`;
    if (q.jenis === 'angka') return `<input id="jawab" aria-labelledby="teks-tanya" inputmode="decimal" maxlength="18" autocomplete="off" value="${aman(String(j ?? '').replace('.', ','))}"${kosong}>`;
    return `<input id="jawab" aria-labelledby="teks-tanya" maxlength="255" autocomplete="off" value="${aman(j)}"${kosong}>`;
};

const layar = {
    buka: () => `
        <h1>${aman(L.judul)}</h1>
        <p class="tempat">${aman(L.tempat)}</p>
        ${L.keterangan ? `<p class="bebas">${aman(L.keterangan)}</p>` : ''}
        ${simpan.baca(`${KUNCI}-terkirim`) ? '<p class="kabar">Jawaban sudah pernah dikirim dari HP ini. Jika itu jawaban Anda, tidak perlu mengisi lagi.</p>' : ''}
        <p>${L.kenal ? 'ID dan nama hanya dipakai untuk memastikan setiap orang mengisi satu kali. Keduanya tidak disimpan bersama jawaban.' : 'Nama Anda tidak ditanyakan.'}</p>
        <p>Jawaban tersimpan di HP ini sampai Anda mengirimnya.</p>
        <button class="utama" type="button" data-mulai>${simpan.baca(`${KUNCI}-terkirim`) ? 'Isi untuk orang lain' : 'Mulai mengisi'}</button>`,
    kenal: () => `
        <h1>Siapa Anda?</h1>
        <p>Isi seperti di kartu karyawan. Tim HSE melihat siapa yang sudah mengisi, tetapi tidak melihat jawabannya per orang.</p>
        <form novalidate>
            <label for="k-id">ID karyawan</label><input id="k-id" autocomplete="off" maxlength="30" value="${aman(s.id)}">
            <label for="k-nama">Nama</label><input id="k-nama" autocomplete="off" maxlength="255" value="${aman(s.nama)}">
            <p class="pesan" role="alert"></p><button class="utama">Lanjut</button>
        </form>
        ${L.pratinjau ? '<p class="kecil">Ini pratinjau. Tekan Lanjut tanpa mengisi apa pun.</p>' : ''}`,
    umum: () => `
        <h1>Data umum</h1>
        <p>Dipakai untuk melihat hasil per kelompok, bukan per orang.</p>
        <form novalidate>
            ${umum().map(([k, l, o], i) => `<label for="d-${i}">${aman(l)}</label>
                <select id="d-${i}" data-k="${aman(k)}"><option value="">Pilih</option>${o.map(([n, t]) => `<option value="${aman(n)}"${nilaiUmum(k) === n ? ' selected' : ''}>${aman(t)}</option>`).join('')}</select>`).join('')}
            <p class="pesan" role="alert"></p><button class="utama">Lanjut ke pertanyaan</button>
        </form>`,
    tanya: () => {
        const semua = tanya(); const no = semua.findIndex((q) => q.kunci === s.kini); const q = semua[no];
        const tunggal = berpilihan(q) && q.jenis !== 'ganda';
        const lanjut = s.dariPeriksa || no + 1 >= semua.length ? 'Periksa jawaban' : 'Berikutnya';
        return `
        <div class="maju" aria-hidden="true"><span style="width:${((no + 1) / semua.length) * 100}%"></span></div>
        <p class="hitung">Pertanyaan ${no + 1} dari ${semua.length}${new Set(semua.map((x) => x.bagian)).size > 1 ? `<br>${aman(q.bagian)}` : ''}</p>
        <h1 class="tanya" id="teks-tanya">${aman(q.teks)}</h1>
        ${q.keterangan ? `<p class="kecil bebas">${aman(q.keterangan)}</p>` : ''}
        <form novalidate>${isian(q)}
            <p class="pesan" role="alert"></p>
            <div class="baris"><button type="button" class="kedua" data-mundur>Kembali</button>
            ${!tunggal || !q.wajib || terisi(s.jawab[q.kunci]) ? `<button class="${tunggal ? 'kedua' : 'utama'}">${lanjut}</button>` : ''}</div>
        </form>`;
    },
    periksa: () => `
        <h1>Periksa jawaban Anda</h1>
        <p>Ketuk satu baris untuk mengubahnya. Setelah dikirim, jawaban tidak bisa diubah.</p>
        <ol class="periksa">${tanya().map((q) => `<li><button type="button" data-ubah="${aman(q.kunci)}"${sah(q) ? '' : ' class="kurang"'}><span>${aman(q.teks)}</span><strong>${aman(tulisan(q))}</strong></button></li>`).join('')}</ol>
        <p class="pesan" role="alert"></p>
        ${L.pratinjau ? '<p class="kabar">Ini pratinjau. Tidak ada jawaban yang dikirim.</p>' : '<button class="utama" type="button" data-kirim>Kirim jawaban</button>'}`,
    selesai: () => `
        <div class="selesai">${tangga(5)}</div>
        <h1>Jawaban terkirim</h1>
        <p>Terima kasih. Anda boleh menutup halaman ini.</p>
        <button class="kedua" type="button" data-ulang>Isi untuk orang lain</button>`,
};

const pesan = (t, fokus) => { const p = $('.pesan'); if (p) p.textContent = t; if (fokus) $(fokus)?.focus(); };

const panggil = async (url, isi) => {
    try {
        const r = await fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify(isi) });
        const j = await r.json().catch(() => ({}));
        if (r.ok) return { ok: true, ...j };
        if (r.status === 429) return { pesan: 'Terlalu banyak kiriman dalam satu menit. Tunggu sebentar, lalu coba lagi.' };
        return { ...j, pesan: j.pesan ?? 'Server belum bisa menerima. Jawaban Anda masih tersimpan di HP ini. Coba lagi beberapa menit lagi.' };
    } catch {
        return { pesan: 'Tidak ada sinyal. Jawaban Anda masih tersimpan di HP ini. Coba lagi saat ada sinyal.' };
    }
};
/** Mencegah tombol ditekan dua kali selama menunggu server. */
const tunggu = async (tombol, kerja) => {
    if (sibuk) return;
    sibuk = true; const t = tombol.textContent; tombol.disabled = true; tombol.textContent = 'Tunggu...';
    try { await kerja(); } finally { sibuk = false; if (tombol.isConnected) { tombol.disabled = false; tombol.textContent = t; } }
};

const maju = () => {
    const semua = tanya(); const no = semua.findIndex((q) => q.kunci === s.kini);
    // Mengubah jawaban dari layar periksa bisa memunculkan pertanyaan lain yang belum diisi.
    const belum = s.dariPeriksa ? semua.find((q) => !sah(q)) : semua[no + 1];
    if (belum) return ke('tanya', belum.kunci);
    s.dariPeriksa = false; ke('periksa');
};

const aksi = {
    buka() { $('[data-mulai]').onclick = () => (L.kenal ? ke('kenal') : setelahKenal()); },
    kenal() {
        $('form').onsubmit = (e) => {
            e.preventDefault(); s.id = $('#k-id').value.trim(); s.nama = $('#k-nama').value.trim();
            if (L.pratinjau) { s.jabatanTetap = false; return setelahKenal(); }
            if (!s.id || !s.nama) return pesan('Isi ID dan nama dahulu.', s.id ? '#k-nama' : '#k-id');
            tunggu($('.utama'), async () => {
                const r = await panggil(alamat.kenal, { id: s.id, nama: s.nama });
                if (!r.ok) return pesan(r.pesan, '#k-id');
                s.jabatanTetap = !!r.jabatan; if (r.jabatan) s.jabatan = r.jabatan;
                setelahKenal();
            });
        };
    },
    umum() {
        $$('select').forEach((x) => (x.onchange = () => {
            const { k } = x.dataset;
            if (k === 'jabatan' || k === 'departemen') s[k] = x.value; else s.umum[k.slice(2)] = x.value;
            catat(); pesan('');
        }));
        $('form').onsubmit = (e) => {
            e.preventDefault(); const no = umum().findIndex(([k]) => !nilaiUmum(k));
            if (no >= 0) return pesan(`Pilih ${umum()[no][1].toLowerCase()} dahulu.`, `#d-${no}`);
            ke('tanya', tanya()[0]?.kunci);
        };
    },
    tanya() {
        const q = tanya().find((x) => x.kunci === s.kini);
        const radio = $$('[role=radio]');
        radio.forEach((b, i) => {
            b.tabIndex = b.getAttribute('aria-checked') === 'true' || (i === 0 && !$('[aria-checked=true]')) ? 0 : -1;
            b.onclick = () => {
                clearTimeout(pindah); s.jawab[q.kunci] = b.dataset.n; catat();
                radio.forEach((x) => x.setAttribute('aria-checked', x === b));
                pindah = setTimeout(maju, 260);
            };
            b.onkeydown = (e) => {
                const d = { ArrowDown: 1, ArrowRight: 1, ArrowUp: -1, ArrowLeft: -1 }[e.key];
                if (d) { e.preventDefault(); radio[(i + d + radio.length) % radio.length].focus(); }
            };
        });
        $$('[type=checkbox]').forEach((c) => (c.onchange = () => { s.jawab[q.kunci] = $$('[type=checkbox]:checked').map((x) => x.value); catat(); pesan(''); }));
        const i = $('#jawab');
        if (i) i.oninput = () => { s.jawab[q.kunci] = q.jenis === 'angka' ? i.value.trim().replace(',', '.') : i.value; catat(); pesan(''); };
        $('form').onsubmit = (e) => {
            e.preventDefault(); clearTimeout(pindah);
            const j = typeof s.jawab[q.kunci] === 'string' ? s.jawab[q.kunci].trim() : s.jawab[q.kunci];
            const x = berpilihan(q) ? (sah(q) ? '' : 'Pilih jawaban dahulu.') : salah(q, j);
            if (x) return pesan(x, '#jawab');
            maju();
        };
        $('[data-mundur]').onclick = () => {
            const semua = tanya(); const no = semua.findIndex((x) => x.kunci === s.kini); s.dariPeriksa = false;
            if (no > 0) return ke('tanya', semua[no - 1].kunci);
            ke(umum().length ? 'umum' : L.kenal ? 'kenal' : 'buka');
        };
    },
    periksa() {
        $$('[data-ubah]').forEach((b) => (b.onclick = () => { s.dariPeriksa = true; ke('tanya', b.dataset.ubah); }));
        const t = $('[data-kirim]');
        if (t) t.onclick = () => {
            const kurang = tanya().find((q) => !sah(q));
            if (kurang) { s.dariPeriksa = true; return ke('tanya', kurang.kunci); }
            tunggu(t, async () => {
                const jawab = Object.fromEntries(tanya().map((q) => [q.kunci, s.jawab[q.kunci]]).filter(([, j]) => terisi(j)));
                const r = await panggil(alamat.kirim, { kirim: s.kirim, id: s.id, nama: s.nama, jabatan: s.jabatan, departemen: s.departemen ? +s.departemen : null, umum: s.umum, jawab, detik: s.mulai ? Math.round((Date.now() - s.mulai) / 1000) : null });
                if (r.ok) {
                    simpan.tulis(`${KUNCI}-terkirim`, true); s = awal(); s.langkah = 'selesai'; simpan.hapus(KUNCI); gambar(); $('h1').tabIndex = -1; $('h1').focus();
                    return;
                }
                if (r.data) { L = r.data; perbaiki(); gambar(); }
                if (r.sebab === 'identitas' || r.sebab === 'sudah_mengisi') ke('kenal');
                pesan(r.pesan);
            });
        };
    },
    selesai() { $('[data-ulang]').onclick = () => { s = awal(); ke('buka'); }; },
};

/** Menyesuaikan langkah yang tersimpan dengan susunan kuesioner sekarang. */
const perbaiki = () => {
    const semua = tanya();
    if (!layar[s.langkah]) s.langkah = 'buka';
    if (['tanya', 'periksa', 'umum'].includes(s.langkah) && L.kenal && !L.pratinjau && !(s.id && s.nama)) s.langkah = 'kenal';
    if (['tanya', 'periksa'].includes(s.langkah) && !umumLengkap()) s.langkah = 'umum';
    if (s.langkah === 'tanya' && !semua.some((q) => q.kunci === s.kini)) s.kini = semua[0]?.kunci;
    if (['tanya', 'periksa'].includes(s.langkah) && !semua.length) s.langkah = 'buka';
};

const gambar = () => {
    const awalan = s.langkah === 'buka' || s.langkah === 'selesai';
    el.innerHTML = `<section class="ks-${s.langkah}">${layar[s.langkah]()}</section>${awalan ? '' : '<button type="button" class="ulang" data-kosongkan>Mulai dari awal</button>'}`;
    aksi[s.langkah]();
    const k = $('[data-kosongkan]');
    // Ketukan kedua yang menghapus, supaya isian tidak hilang karena salah tekan.
    if (k) k.onclick = () => { if (k.dataset.yakin) { s = awal(); simpan.hapus(KUNCI); ke('buka'); } else { k.dataset.yakin = 1; k.textContent = 'Ketuk lagi untuk menghapus semua isian'; } };
};
perbaiki();
gambar();
// Huruf diambil sekarang, karena layar berikutnya bisa dibuka tanpa sinyal.
for (const h of ['400', '500', '600']) document.fonts?.load(`${h} 1em Barlow`);
document.fonts?.load("700 1em 'Barlow Semi Condensed'");
