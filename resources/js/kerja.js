// Isian assessor: daftar item di kiri, rubrik di kanan, bergantian di HP.
// Teks yang belum terkirim disimpan di perangkat dan dikirim ulang saat sinyal kembali.
const data = JSON.parse(document.getElementById('data-kerja').textContent);
const el = document.getElementById('kerja');
const $ = (s, di = el) => di.querySelector(s);
const $$ = (s, di = el) => [...di.querySelectorAll(s)];
const aman = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => `&#${c.charCodeAt(0)};`);
const tangga = (n) => `<svg class="tangga" viewBox="0 0 40 26" aria-hidden="true">${[1, 2, 3, 4, 5].map((i) => `<rect x="${(i - 1) * 8}" y="${26 - i * 5}" width="7" height="${i * 5}" class="${i <= n ? 'isi' : ''}"/>`).join('')}</svg>`;
const token = document.querySelector('meta[name=csrf-token]').content;

const KUNCI = `kerja-${data.pengguna}-${data.id}`;
const antre = (() => { try { return JSON.parse(localStorage.getItem(KUNCI)) ?? {}; } catch { return {}; } })();
const simpanAntre = () => { try { Object.keys(antre).length ? localStorage.setItem(KUNCI, JSON.stringify(antre)) : localStorage.removeItem(KUNCI); } catch { /* penyimpanan ditolak: tetap terkirim selama halaman terbuka */ } };

const B = data.butir;
const kosong = () => ({ skor: null, na: false, catatan: '', angka: null, skor_otomatis: null, alasan_ganti: '', sah: false, kurang: [], versi: 0, foto: [], bukti: [] });
B.forEach((b) => { b.isi = { ...kosong(), ...b.isi, ...(data.ubah ? antre[b.id]?.isi : null) }; });
let no = Math.max(0, B.findIndex((b) => `#${b.kode}` === location.hash.split('/')[0]));
let saring = { parameter: '', belum: false };
let habis = false;

/* ---------- Mengirim ---------- */

const minta = async (alamat, metode = 'GET', isi = null) => {
    const form = isi instanceof FormData;
    const r = await fetch(alamat, { method: metode, body: form || !isi ? isi : JSON.stringify(isi), headers: { Accept: 'application/json', 'X-CSRF-TOKEN': token, ...(form || !isi ? {} : { 'Content-Type': 'application/json' }) } });
    const j = await r.json().catch(() => ({}));
    if (r.status === 401 || r.status === 419) habis = true;
    return { ok: r.ok, status: r.status, ...j };
};
const pesanDari = (r, bawaan) => (r.status === 413 ? 'Berkasnya terlalu besar.' : Object.values(r.errors ?? {})[0]?.[0] ?? (r.message || bawaan));

const keadaan = (teks, tunda = false) => { const k = $('#keadaan'); k.textContent = teks; k.classList.toggle('tunda', tunda); };
let jadwal, sedang = null, gagal = false;
const kirimAntre = () => (sedang ??= (async () => {
    clearTimeout(jadwal);
    gagal = false;
    for (const kunci of Object.keys(antre)) {
        const a = antre[kunci];
        keadaan('Menyimpan...');
        let r;
        try { r = await minta(kunci === 'umum' ? data.alamat.isian : `${data.alamat.isian}/butir/${kunci}`, 'PUT', a.isi); } catch { r = null; }
        if (!r || r.status >= 500 || r.status === 429 || habis) {
            gagal = true;
            keadaan(habis ? 'Sesi Anda habis. Muat ulang halaman lalu masuk lagi. Isian tetap tersimpan di perangkat ini.' : 'Belum tersimpan karena sambungan terputus. Isian aman di perangkat ini dan dikirim lagi otomatis.', true);
            if (!habis) jadwal = setTimeout(kirimAntre, 10000);
            return false;
        }
        const utuh = antre[kunci] === a;
        if (utuh) { delete antre[kunci]; simpanAntre(); }
        if (kunci === 'umum') { if (!r.ok) { keadaan(pesanDari(r, 'Data umum belum tersimpan.'), true); return false; } continue; }
        const b = B.find((x) => x.id === +kunci);
        if (!b) continue;
        if (r.ok) terima(b, r.isi, utuh);
        else if (r.status === 409) { delete antre[kunci]; simpanAntre(); b.isi = r.isi; b.galat = r.message; b === B[no] ? rinci() : null; }
        else { b.galat = pesanDari(r, 'Isian ini belum tersimpan.'); b.isi.sah = false; b === B[no] && info(); }
    }
    keadaan('Tersimpan.');
    return true;
})().finally(() => { sedang = null; daftar(); if (!gagal && Object.keys(antre).length) jadwalkan(); }));
const jadwalkan = () => { clearTimeout(jadwal); jadwal = setTimeout(kirimAntre, 700); };

/** Jawaban server dipakai utuh, kecuali assessor sudah mengetik lagi sejak dikirim. */
const terima = (b, isi, utuh = true) => {
    b.galat = null;
    b.isi = utuh ? isi : { ...isi, ...antre[b.id].isi, versi: isi.versi };
    if (!utuh) { antre[b.id] = { ...antre[b.id], isi: { ...antre[b.id].isi, versi: isi.versi } }; simpanAntre(); }
    if (b === B[no]) { rubrik(); info(); lampiran(); }
};
const ubah = (b, baru) => {
    Object.assign(b.isi, baru);
    b.galat = null;
    const { skor, na, catatan, angka, alasan_ganti, versi } = b.isi;
    antre[b.id] = { isi: { skor, na, catatan, angka, alasan_ganti, versi } };
    simpanAntre();
    keadaan('Menyimpan...');
    jadwalkan();
};
addEventListener('online', kirimAntre);
addEventListener('beforeunload', (e) => { if (Object.keys(antre).length && !habis) { kirimAntre(); e.preventDefault(); } });

/* ---------- Daftar item ---------- */

const terisi = (b) => b.isi.skor !== null || b.isi.na;
const jumlah = () => B.filter((b) => b.isi.sah).length;
const tampil = () => B.filter((b) => (!saring.parameter || b.parameter === saring.parameter) && (!saring.belum || !b.isi.sah || b === B[no]));
const daftar = () => {
    $('#jumlah').textContent = `${jumlah()} dari ${B.length} item lengkap.`;
    $('#maju').style.width = `${(jumlah() / B.length) * 100}%`;
    let par = '';
    $('#item').innerHTML = tampil().map((b) => {
        const judul = data.bersama && b.parameter !== par ? `<li class="judul-parameter">${aman(par = b.parameter)}</li>` : '';
        const nilai = b.isi.na ? 'N/A' : b.isi.skor ?? '';
        return `${judul}<li><button type="button" data-id="${b.id}" ${b === B[no] ? 'aria-current="true"' : ''}><span class="kode-item">${b.kode}</span><span class="nama-item">${aman(b.nama)}</span>
            <span class="skor-item ${b.isi.sah ? 'ok' : terisi(b) ? 'kurang' : ''}">${nilai || '<span class="sr-only">Belum diisi</span>'}${terisi(b) && !b.isi.sah ? '<span class="sr-only">, belum lengkap</span>' : ''}</span></button></li>`;
    }).join('') || '<li class="py-4">Semua item di pilihan ini sudah lengkap.</li>';
};
$('#item').onclick = (e) => { const t = e.target.closest('[data-id]'); if (t) buka(B.findIndex((b) => b.id === +t.dataset.id)); };
if (B.length > 20) {
    const par = [...new Set(B.map((b) => b.parameter))];
    $('#saring').innerHTML = `<select class="isian" aria-label="Parameter"><option value="">Semua parameter</option>${par.map((p) => `<option>${aman(p)}</option>`).join('')}</select>
        <label class="centang"><input type="checkbox"> Hanya yang belum lengkap</label>`;
    $('#saring select').onchange = (e) => { saring.parameter = e.target.value; daftar(); };
    $('#saring input').onchange = (e) => { saring.belum = e.target.checked; daftar(); };
}
const buka = (i, gulir = true) => {
    no = i;
    el.classList.add('buka-item');
    history.replaceState(null, '', `#${B[no].kode}`);
    daftar(); rinci();
    if (gulir) { matchMedia('(max-width: 1023px)').matches ? scrollTo(0, 0) : $('#rinci').scrollIntoView({ block: 'start' }); $('#judul-item').focus({ preventScroll: true }); }
};
const keDaftar = () => { el.classList.remove('buka-item'); daftar(); $('#item [aria-current]')?.scrollIntoView({ block: 'center' }); };

/* ---------- Rincian satu item ---------- */

const mati = data.ubah ? '' : 'disabled';
const angkaJs = (s) => { const t = String(s).trim().replace(',', '.'); return t === '' ? null : Number.isFinite(+t) && +t >= 0 ? +t : NaN; };
const teksAngka = (x) => (x === null || x === undefined ? '' : String(x).replace('.', ','));
const isianAngka = (b) => {
    const a = b.aturan, n = b.isi.angka ?? {};
    const satu = (k, label) => `<div><label for="angka-${k}">${label}</label><input class="isian" id="angka-${k}" data-angka="${k}" inputmode="decimal" value="${teksAngka(n[k])}" ${mati}></div>`;
    const isi = {
        smkp: () => `<p class="pt-3">${n.tahun_1 ?? n.tahun_2 ?? null ? `${aman(a.sebutan)}: ${[n.tahun_1, n.tahun_2].filter((x) => x !== null && x !== undefined).map(teksAngka).join(' dan ')}.` : `${aman(a.sebutan)} belum diisi.`} <a class="tautan" href="${data.alamat.smkp}">Buka nilai audit SMKP</a></p>`,
        persen: () => `<div class="kisi-angka">${satu('realisasi', 'Realisasi')}${satu('target', 'Target')}</div>${satu('nilai', 'Atau langsung persentasenya (%)')}`,
        jumlah: () => satu('nilai', `${aman(a.sebutan)}, 2 tahun terakhir`),
        rasio: () => `<div class="kisi-angka">${satu('tahun_1', `${aman(a.sebutan)} tahun terakhir`)}${satu('tahun_2', `${aman(a.sebutan)} tahun sebelumnya`)}</div>`,
    }[a.jenis]();
    return `<div class="angka">${isi}${a.syarat ? `<label class="centang mt-3"><input type="checkbox" id="syarat" ${n.syarat ? 'checked' : ''} ${mati}> <span>Sudah dipastikan: ${aman(a.syarat)}</span></label>` : ''}<p class="aturan" id="hasil-angka"></p></div>`;
};

const rinci = () => {
    const b = B[no], i = b.isi;
    $('#rinci').innerHTML = `
        <button type="button" class="tautan hanya-hp" id="ke-daftar">Lihat semua item</button>
        <p class="text-redup">Item ${b.kode}${b.metode ? `, ${aman(b.metode)}` : ''}</p>
        <h2 class="text-[1.6rem] outline-0" id="judul-item" tabindex="-1">${aman(b.nama)}</h2>
        ${b.tanya ? `<p class="tanya">${aman(b.tanya)}</p>` : ''}
        ${b.dokumen ? `<details class="catatan-lain"><summary>Dokumen yang diperiksa</summary><p class="whitespace-pre-line">${aman(b.dokumen)}</p></details>` : ''}
        ${b.lalu ? `<details class="catatan-lain"><summary>Periode lalu: skor ${aman(b.lalu.skor)}</summary><p class="whitespace-pre-line">${aman(b.lalu.catatan ?? 'Tanpa catatan.')}</p></details>` : ''}
        ${b.ganda.length ? `<details class="catatan-lain" open><summary>Sudah ditanyakan dengan cara lain</summary>${b.ganda.map((g) => `<p class="mt-1.5 whitespace-pre-line"><strong class="font-semibold">${aman(g.judul)}.</strong> ${aman(g.catatan)}</p>`).join('')}<p class="mt-1.5 text-redup">Skornya tidak ditampilkan supaya penilaian Anda tetap terpisah.</p></details>` : ''}
        ${b.aturan && !i.na ? isianAngka(b) : ''}
        <div class="rubrik" id="rubrik" role="radiogroup" aria-label="Rubrik item ${b.kode}"></div>
        <div id="ganti"></div>
        <label class="centang mt-2"><input type="checkbox" id="na" ${i.na ? 'checked' : ''} ${mati}> Tidak berlaku di site ini (N/A)</label>
        <label for="catatan" id="label-catatan"></label>
        <textarea class="isian" id="catatan" rows="3" maxlength="4000" ${mati}>${aman(i.catatan)}</textarea>
        <div id="lampiran"></div>
        <p class="aturan" id="info" role="status"></p>
        <p class="mt-2 text-[.95rem] text-redup" id="oleh"></p>
        <div class="baris-tombol"><button type="button" class="kedua" id="mundur" ${no ? '' : 'disabled'}>Sebelumnya</button><button type="button" class="tombol" id="lanjut">${no + 1 < B.length ? 'Item berikutnya' : 'Kembali ke daftar'}</button></div>`;
    rubrik(); info(); lampiran();

    $('#ke-daftar').onclick = keDaftar;
    $('#mundur').onclick = () => buka(no - 1);
    $('#lanjut').onclick = () => (no + 1 < B.length ? buka(no + 1) : keDaftar());
    $('#na').onchange = (e) => { ubah(b, { na: e.target.checked, skor: null }); rinci(); daftar(); $('#na').focus({ preventScroll: true }); };
    $('#catatan').oninput = (e) => ubah(b, { catatan: e.target.value });
    $$('[data-angka]').forEach((x) => (x.oninput = () => {
        const n = angkaJs(x.value);
        x.toggleAttribute('aria-invalid', Number.isNaN(n));
        if (Number.isNaN(n)) return;
        const angka = { ...b.isi.angka, [x.dataset.angka]: n };
        // Realisasi dan target menggantikan persentase, dan sebaliknya.
        for (const k of x.dataset.angka === 'nilai' ? ['realisasi', 'target'] : ['nilai']) { delete angka[k]; const lain = $(`#angka-${k}`); if (lain) lain.value = ''; }
        ubah(b, { angka, skor: b.isi.alasan_ganti ? b.isi.skor : null });
    }));
    if ($('#syarat')) $('#syarat').onchange = (e) => ubah(b, { angka: { ...b.isi.angka, syarat: e.target.checked }, skor: b.isi.alasan_ganti ? b.isi.skor : null });
};

const rubrik = () => {
    const b = B[no], i = b.isi, fokus = document.activeElement?.dataset?.n;
    $('#rubrik').innerHTML = b.rubrik.map((r, k) => `<button type="button" role="radio" aria-checked="${i.skor === k + 1}" data-n="${k + 1}" tabindex="${(i.skor ?? 1) === k + 1 ? 0 : -1}" ${mati}>
        <span class="tinggi">${tangga(k + 1)}<b>${k + 1}</b></span><span><strong>${data.level[k]}</strong><span class="isi-rubrik">${aman(r)}</span>${b.aturan ? `<span class="batas">Otomatis: ${aman(b.aturan.batas[k])}</span>` : ''}</span></button>`).join('');
    if (fokus) $(`#rubrik [data-n="${fokus}"]`)?.focus({ preventScroll: true });
    const semua = $$('#rubrik button');
    semua.forEach((x, k) => {
        x.onclick = () => {
            const tadinyaNa = i.na;
            ubah(b, { skor: k + 1, na: false, alasan_ganti: k + 1 === b.isi.skor_otomatis ? '' : b.isi.alasan_ganti });
            tadinyaNa ? rinci() : (rubrik(), info());
            daftar();
            $(`#rubrik [data-n="${k + 1}"]`).focus({ preventScroll: true });
        };
        x.onkeydown = (e) => { const d = { ArrowDown: 1, ArrowRight: 1, ArrowUp: -1, ArrowLeft: -1 }[e.key]; if (d) { e.preventDefault(); semua[(k + d + 5) % 5].focus(); } };
    });
    const perlu = b.aturan && !i.na && i.skor !== null && i.skor !== i.skor_otomatis;
    if (!perlu) $('#ganti').innerHTML = '';
    else if (!$('#alasan-ganti')) {
        $('#ganti').innerHTML = `<label for="alasan-ganti">Alasan mengganti skor otomatis</label><textarea class="isian" id="alasan-ganti" rows="2" maxlength="1000" ${mati}>${aman(i.alasan_ganti)}</textarea>`;
        $('#alasan-ganti').oninput = (e) => ubah(b, { alasan_ganti: e.target.value });
    }
};
const info = () => {
    const b = B[no], i = b.isi;
    $('#label-catatan').textContent = i.na ? 'Alasan tidak berlaku' : data.foto && !data.bersama ? 'Catatan pengamatan' : 'Justifikasi';
    $('#catatan').placeholder = i.na ? 'Misalnya: tidak ada kegiatan peledakan di site ini' : data.bersama ? 'Isi dokumen yang mendukung skornya' : data.foto ? 'Tulis apa yang Anda lihat, bukan kesimpulan' : 'Contoh nyata yang disebut peserta';
    const kurang = b.galat ? [b.galat] : antre[b.id] ? [] : i.kurang;
    $('#info').textContent = kurang.length ? kurang.join(' ') : i.na ? 'N/A memerlukan alasan tertulis.' : data.tanya_dokumen;
    $('#info').classList.toggle('aktif', kurang.length > 0);
    $('#oleh').textContent = i.oleh ? `Terakhir diubah ${i.oleh}` : '';
    if ($('#hasil-angka')) $('#hasil-angka').textContent = i.skor_otomatis ? `Skor otomatis: ${i.skor_otomatis}, ${data.level[i.skor_otomatis - 1]}.` : b.aturan.syarat && !i.angka?.syarat ? 'Skor otomatis muncul setelah angka diisi dan syaratnya dipastikan.' : 'Skor otomatis muncul setelah angkanya diisi.';
};

/* ---------- Foto dan dokumen ---------- */

const lampiran = () => {
    const b = B[no], i = b.isi;
    const dok = data.dokumen ? `<h3 class="mt-5 font-semibold">Dokumen</h3><ul class="bukti">${i.bukti.map((d) => `<li><span><a class="tautan" href="${aman(d.alamat)}" target="_blank" rel="noopener noreferrer">${aman(d.judul)}</a>
        ${d.habis ? '<span class="tanda">Masa berlakunya sudah habis.</span>' : ''}${d.tinjau ? '<span class="tanda">Dari periode lalu, perlu ditinjau.</span>' : ''}</span>
        ${data.ubah ? `<span class="flex gap-4">${d.tinjau ? `<button type="button" class="text-tua2!" data-tinjau="${d.id}">Masih berlaku</button>` : ''}<button type="button" data-lepas="${d.id}" aria-label="Lepas ${aman(d.judul)}">Lepas</button></span>` : ''}</li>`).join('')}</ul>
        ${data.ubah ? '<button type="button" class="kedua mt-3" id="tambah-dokumen">Tambah dokumen</button>' : ''}` : '';
    const foto = data.foto && !data.latihan ? `<div class="mt-4">${data.ubah && i.foto.length < data.maks_foto ? '<label class="kedua cursor-pointer inline-flex! focus-within:outline-3 focus-within:outline-tua2" for="foto">Tambah foto<input type="file" id="foto" accept="image/*" multiple class="sr-only"></label>' : ''}
        <div class="kisi">${i.foto.map((f, n) => `<figure><a href="${f.alamat}" target="_blank" rel="noopener"><img src="${f.alamat}" alt="Foto bukti ${n + 1}" loading="lazy"></a>${data.ubah ? `<button type="button" data-buang="${f.id}" aria-label="Hapus foto ${n + 1}">Hapus</button>` : ''}</figure>`).join('')}</div><p class="pesan" id="pesan-foto" role="alert"></p></div>` : '';
    $('#lampiran').innerHTML = dok + foto;

    const lakukan = async (alamat, metode, isi, pesan) => {
        let r;
        try { await kirimAntre(); r = await minta(`${data.alamat.isian}${alamat}`, metode, isi); } catch { r = { ok: false }; }
        if (r.ok) { terima(b, r.isi, !antre[b.id]); daftar(); return true; }
        b.galat = pesanDari(r, pesan);
        if (b === B[no]) info();
        return false;
    };
    lampiran.lakukan = lakukan;
    $$('[data-lepas]').forEach((x) => (x.onclick = () => lakukan(`/butir/${b.id}/dokumen/${x.dataset.lepas}`, 'DELETE', null, 'Dokumen belum terlepas. Periksa sambungan Anda.')));
    $$('[data-tinjau]').forEach((x) => (x.onclick = () => lakukan(`/butir/${b.id}/dokumen`, 'POST', { dokumen: +x.dataset.tinjau }, 'Belum tersimpan. Periksa sambungan Anda.')));
    $$('[data-buang]').forEach((x) => (x.onclick = () => lakukan(`/foto/${x.dataset.buang}`, 'DELETE', null, 'Foto belum terhapus. Periksa sambungan Anda.')));
    if ($('#tambah-dokumen')) $('#tambah-dokumen').onclick = () => pilihDokumen(b, lakukan);
    if ($('#foto')) $('#foto').onchange = async (e) => {
        const berkas = [...e.target.files];
        for (const [n, f] of berkas.entries()) {
            if (b === B[no]) $('#pesan-foto').textContent = `Mengirim foto ${n + 1} dari ${berkas.length}...`;
            const isi = new FormData();
            isi.append('foto', await kecilkan(f), 'foto.jpg');
            if (!(await lakukan(`/butir/${b.id}/foto`, 'POST', isi, 'Foto belum terkirim karena sambungan terputus. Pilih lagi fotonya saat ada sinyal.'))) {
                if (b === B[no]) $('#pesan-foto').textContent = '';
                break;
            }
        }
    };
};
/** Diperkecil di HP supaya hemat kuota. Gambar ulang ini juga membuang lokasi yang tertanam di fotonya. */
const kecilkan = async (f) => {
    try {
        const g = await createImageBitmap(f, { imageOrientation: 'from-image' });
        const skala = Math.min(1, 1600 / Math.max(g.width, g.height));
        const c = Object.assign(document.createElement('canvas'), { width: Math.round(g.width * skala), height: Math.round(g.height * skala) });
        c.getContext('2d').drawImage(g, 0, 0, c.width, c.height);
        return (await new Promise((ya) => c.toBlob(ya, 'image/jpeg', 0.82))) ?? f;
    } catch { return f; }
};

const pilihDokumen = (b, lakukan) => {
    const d = document.createElement('dialog');
    d.setAttribute('aria-labelledby', 'judul-dokumen');
    d.innerHTML = `<div class="flex items-start justify-between gap-4"><h2 class="text-2xl" id="judul-dokumen">Tambah dokumen</h2><button type="button" class="tautan" data-tutup>Tutup</button></div>
        <label class="mt-3 mb-1 block font-semibold" for="cari-dokumen">Cari dokumen yang sudah ada</label><input class="isian" type="search" id="cari-dokumen" placeholder="Judul dokumen">
        <ul class="bukti max-h-56 overflow-y-auto" id="hasil-dokumen"></ul>
        <details class="mt-4"><summary class="tautan">Tambahkan dokumen baru</summary><form id="dokumen-baru" class="grid gap-3 pt-1">
            <div><label class="mb-1 block font-semibold" for="d-judul">Judul</label><input class="isian" id="d-judul" name="judul" required maxlength="200" placeholder="Misalnya: Laporan audit internal SMKP 2026"></div>
            <div><label class="mb-1 block font-semibold" for="d-berkas">Berkas, paling besar 20 MB</label><input class="isian" id="d-berkas" name="berkas" type="file" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png"></div>
            <div><label class="mb-1 block font-semibold" for="d-url">Atau tautan ke dokumen</label><input class="isian" id="d-url" name="url" type="url" placeholder="https://"></div>
            <div class="grid gap-3 sm:grid-cols-2"><div><label class="mb-1 block font-semibold" for="d-tanggal">Tanggal dokumen</label><input class="isian" id="d-tanggal" name="tanggal" type="date"></div><div><label class="mb-1 block font-semibold" for="d-sampai">Berlaku sampai</label><input class="isian" id="d-sampai" name="berlaku_sampai" type="date"></div></div>
            <button class="tombol">Simpan dan pakai</button></form></details><p class="pesan mt-3" role="alert"></p>`;
    document.body.append(d);
    d.onclose = () => { d.remove(); $('#tambah-dokumen')?.focus(); };
    $('[data-tutup]', d).onclick = () => d.close();
    const galat = (t) => ($('.pesan', d).textContent = t);
    const pakai = async (id) => ((await lakukan(`/butir/${b.id}/dokumen`, 'POST', { dokumen: id }, 'Belum tersimpan. Periksa sambungan Anda.')) ? d.close() : galat(b.galat));
    let tunggu, urut = 0;
    const cari = async (kata = '') => {
        const ini = ++urut;
        const r = await minta(`${data.alamat.dokumen}?cari=${encodeURIComponent(kata)}`).catch(() => ({ ok: false }));
        if (ini !== urut) return;
        $('#hasil-dokumen', d).innerHTML = r.ok ? r.dokumen.map((x) => `<li><span>${aman(x.judul)}<span class="block text-[.95rem] text-redup">${aman(x.ket)}</span>${x.habis ? '<span class="tanda">Masa berlakunya sudah habis.</span>' : ''}</span><button type="button" class="text-tua2!" data-pakai="${x.id}">Pakai</button></li>`).join('') || '<li class="py-3">Belum ada dokumen yang cocok.</li>' : '<li class="py-3">Daftar dokumen tidak bisa dimuat. Periksa sambungan Anda.</li>';
        $$('[data-pakai]', d).forEach((x) => (x.onclick = () => pakai(+x.dataset.pakai)));
    };
    $('#cari-dokumen', d).oninput = (e) => { clearTimeout(tunggu); tunggu = setTimeout(() => cari(e.target.value), 300); };
    $('#dokumen-baru', d).onsubmit = async (e) => {
        e.preventDefault();
        const tombol = $('.tombol', d), isi = new FormData(e.target);
        if (!isi.get('berkas').size) isi.delete('berkas');
        tombol.disabled = true;
        galat('');
        const r = await minta(data.alamat.dokumen, 'POST', isi).catch(() => ({ ok: false }));
        r.ok ? await pakai(r.dokumen.id) : galat(pesanDari(r, 'Dokumen belum tersimpan. Periksa sambungan Anda.'));
        tombol.disabled = false;
    };
    cari();
    d.showModal();
};

/* ---------- Data umum dan kirim ---------- */

const umum = $('#umum');
if (umum && data.ubah) {
    umum.onsubmit = (e) => e.preventDefault();
    umum.oninput = () => {
        const isi = { data_umum: {} };
        for (const [k, v] of new FormData(umum)) { const m = k.match(/^data_umum\[(.+)\]$/); m ? (isi.data_umum[m[1]] = v || null) : (isi[k] = v || null); }
        antre.umum = { isi };
        simpanAntre();
        jadwalkan();
    };
}
if ($('#kirim')) $('#kirim').onclick = async (e) => {
    const p = $('#pesan-kirim'), kosongnya = B.filter((b) => !terisi(b)).length;
    p.textContent = '';
    if (kosongnya && !data.latihan && kosongnya < B.length && !confirmKosong(p, kosongnya)) return;
    e.target.disabled = true;
    const beres = await kirimAntre();
    const r = beres ? await minta(`${data.alamat.isian}/kirim`, 'POST').catch(() => ({ ok: false })) : { ok: false, message: 'Masih ada isian yang belum tersimpan. Tunggu sinyal, lalu kirim lagi.' };
    if (r.ok) { location.href = r.ke; return; }
    p.textContent = pesanDari(r, 'Belum terkirim karena sambungan terputus. Coba lagi.');
    e.target.disabled = false;
};
let sudahDiingatkan = false;
const confirmKosong = (p, n) => {
    if (sudahDiingatkan) return true;
    sudahDiingatkan = true;
    p.textContent = `Masih ada ${n} item yang belum diisi. Tekan sekali lagi untuk mengirim tanpa item itu.`;
    return false;
};

daftar();
rinci();
if (location.hash) el.classList.add('buka-item');
if (Object.keys(antre).length && data.ubah) kirimAntre();
