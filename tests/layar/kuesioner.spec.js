import { expect, masuk, periksa, test } from './alat.js';

test.describe.configure({ timeout: 90_000 });

const pilih = async (page, label, isi) => {
    await page.getByRole('combobox', { name: label }).click();
    await page.getByRole('option', { name: isi, exact: true }).first().click();
};

/** Menyusun kuesioner baru lewat Builder, membuat satu link per site, lalu mengembalikan alamatnya. */
test('menyusun kuesioner, mengisi dari HP, dan melihat jawabannya', async ({ page, browser, baseURL }, info) => {
    const nama = `Uji ${info.project.name} ${Date.now()}`;
    await masuk(page, 'super-admin');
    await page.goto('/admin/kuesioner');
    await periksa(page, info, 'kuesioner-daftar');
    await page.getByRole('button', { name: /buat kuesioner/i }).click();
    await page.getByLabel('Nama kuesioner').fill(nama);
    await pilih(page, 'Modul', 'Evaluasi training');
    await page.getByRole('dialog').getByRole('button', { name: 'Buat', exact: true }).click();
    await page.waitForURL(/\/builder/);

    const tambah = async (teks, jenis, lanjut) => {
        await page.getByRole('button', { name: 'Tambah pertanyaan' }).click();
        const kotak = page.getByRole('dialog');
        await kotak.getByLabel('Pertanyaan', { exact: false }).first().fill(teks);
        if (jenis) { await kotak.getByRole('combobox', { name: 'Jenis jawaban' }).click(); await page.getByRole('option', { name: jenis, exact: true }).click(); await page.waitForTimeout(600); }
        await lanjut?.(kotak);
        if (jenis === 'Pilihan tunggal') await periksa(page, info, 'builder-pertanyaan-baru');
        await kotak.getByRole('button', { name: 'Simpan pertanyaan' }).click();
        await expect(page.locator('.b-soal').getByText(teks, { exact: true })).toBeVisible();
        await expect(kotak).toBeHidden();
    };
    await tambah('Materi mudah dipahami.');
    await tambah('Pilih satu warna', 'Pilihan tunggal', async (k) => {
        await k.locator('table input[type=text]').nth(0).fill('Merah');
        await k.locator('table input[type=text]').nth(1).fill('Biru');
    });
    await tambah('Berapa kali terlambat?', 'Angka');
    await tambah('Pernah ikut sebelumnya?', 'Ya atau tidak');
    await tambah('Tahun berapa ikut?', 'Teks pendek', async (k) => {
        await k.getByRole('combobox', { name: 'Pertanyaan' }).click();
        await page.getByRole('option', { name: 'Pernah ikut sebelumnya?' }).click();
        await k.getByLabel('Ya', { exact: true }).check();
    });
    await periksa(page, info, 'builder-pertanyaan');

    await page.getByRole('button', { name: /^Data responden/ }).click();
    await expect(page.getByText('Cara mengenali responden').first()).toBeVisible();
    await page.waitForTimeout(500);
    await periksa(page, info, 'builder-responden');

    await page.getByRole('button', { name: 'Tambah pengaturan', exact: true }).click();
    await page.getByRole('dialog').getByLabel('Jabatan').check();
    await page.getByRole('dialog').getByRole('button', { name: 'Tambah', exact: true }).click();
    await page.getByRole('button', { name: 'Ambil dari daftar karyawan' }).click();
    await expect(page.getByText(/jabatan ditambahkan/)).toBeVisible();
    await page.getByRole('button', { name: 'Simpan perubahan' }).click();
    await expect(page.getByText('Perubahan tersimpan')).toBeVisible();
    await periksa(page, info, 'builder-jabatan');

    await page.goto(page.url().replace(/builder.*/, 'link'));
    await page.getByRole('button', { name: 'Buat link' }).click();
    await page.getByRole('dialog').getByRole('button', { name: 'Site' }).click();
    await page.getByRole('option', { name: 'Site Contoh A' }).click();
    await page.keyboard.press('Escape');
    await page.getByRole('dialog').getByRole('button', { name: 'Buat link' }).click();
    await expect(page.getByText('1 link dibuat')).toBeVisible();
    await page.getByRole('button', { name: 'QR' }).click();
    await expect(page.locator('.b-qr svg')).toBeVisible();
    await page.waitForTimeout(500);
    await periksa(page, info, 'link-qr');
    const unduhan = page.waitForEvent('download');
    await page.getByRole('button', { name: 'Unduh gambar PNG' }).click();
    const qr = await unduhan;
    expect(qr.suggestedFilename()).toContain('Site Contoh A');
    await qr.saveAs(`test-results/layar/${info.project.name}-qr.png`);
    const alamat = (await page.locator('.b-qr p').innerText()).trim();

    // Responden: browser lain, tanpa login.
    const lain = await browser.newContext({ viewport: { width: 375, height: 760 }, baseURL });
    const hp = await lain.newPage();
    await hp.goto(new URL(alamat).pathname);
    await expect(hp.getByRole('heading', { level: 1 })).toHaveText(nama);
    await periksa(hp, info, 'isi-1-buka');
    await hp.getByRole('button', { name: 'Mulai mengisi' }).click();
    await hp.getByLabel('Jabatan').selectOption('Operator');
    await hp.getByRole('button', { name: 'Lanjut' }).click();
    await expect(hp.getByRole('alert')).toHaveText('Pilih departemen dahulu.');
    await hp.getByLabel('Departemen').selectOption('Plant');
    await periksa(hp, info, 'isi-2-umum');
    await hp.getByRole('button', { name: 'Lanjut' }).click();

    // Setelah terbuka, mengisi tidak memerlukan sinyal.
    await hp.waitForLoadState('networkidle');
    await lain.setOffline(true);
    expect(await hp.evaluate(() => document.fonts.check('500 1em Barlow'))).toBe(true);
    await periksa(hp, info, 'isi-3-skala');
    await hp.getByRole('radio', { name: 'Setuju', exact: true }).click();
    await hp.getByRole('radio', { name: 'Biru' }).click();
    await expect(hp.getByRole('heading', { level: 1 })).toHaveText('Berapa kali terlambat?');
    await hp.getByRole('button', { name: 'Berikutnya' }).click();
    await expect(hp.getByRole('alert')).toHaveText('Isi jawaban dahulu.');
    await hp.getByRole('textbox').fill('0');
    await lain.setOffline(false);
    await hp.reload();
    await expect(hp.getByRole('textbox')).toHaveValue('0');
    await hp.getByRole('button', { name: 'Berikutnya' }).click();
    await hp.getByRole('radio', { name: 'Tidak' }).click();
    // Pertanyaan bersyarat dilewati, lalu muncul setelah jawabannya diubah.
    await expect(hp.getByRole('heading', { level: 1 })).toHaveText('Periksa jawaban Anda');
    await hp.getByRole('button', { name: /Pernah ikut/ }).click();
    await hp.getByRole('radio', { name: 'Ya' }).click();
    await expect(hp.getByRole('heading', { level: 1 })).toHaveText('Tahun berapa ikut?');
    await hp.getByRole('textbox').fill('=2024');
    await hp.getByRole('button', { name: 'Periksa jawaban' }).click();
    await periksa(hp, info, 'isi-4-periksa');
    await lain.setOffline(true);
    await hp.getByRole('button', { name: 'Kirim jawaban' }).click();
    await expect(hp.getByRole('alert')).toContainText('Tidak ada sinyal');
    await lain.setOffline(false);
    await hp.getByRole('button', { name: 'Kirim jawaban' }).click();
    await expect(hp.getByRole('heading', { level: 1 })).toHaveText('Jawaban terkirim');
    await periksa(hp, info, 'isi-5-selesai');
    await hp.reload();
    await expect(hp.getByText('Jawaban sudah pernah dikirim dari HP ini.')).toBeVisible();
    await lain.close();

    await page.goto(page.url().replace(/link.*/, 'jawaban'));
    await expect(page.getByText('4 - Setuju')).toBeVisible();
    await expect(page.getByText('=2024')).toBeVisible();
    await periksa(page, info, 'jawaban');
});

test('merekap jawaban dan menyaringnya per site', async ({ page }, info) => {
    await masuk(page, 'super-admin');
    await page.goto('/admin/kuesioner?search=Evaluasi+training+(contoh)');
    await page.getByRole('link', { name: 'Evaluasi training (contoh)' }).first().click();
    await page.waitForURL(/builder/);
    await page.goto(page.url().replace(/builder.*/, 'rekap'));
    await page.getByText('Rata-rata menurut site').first().click();
    await expect(page.getByRole('cell', { name: 'Site Contoh B' }).first()).toBeVisible();
    await periksa(page, info, 'rekap');
    await page.getByLabel('Site').selectOption({ label: 'Site Contoh B' });
    await expect(page.getByText('Rata-rata menurut site')).toHaveCount(0);
});

test('dua kiriman bersamaan pada sisa satu jawaban hanya diterima satu', async ({ page, request }, info) => {
    await masuk(page, 'super-admin');
    await page.goto('/admin/kuesioner?search=Evaluasi+training+(contoh)');
    await page.getByRole('link', { name: 'Evaluasi training (contoh)' }).first().click();
    await page.waitForURL(/builder/);
    await page.goto(page.url().replace(/builder.*/, 'link'));
    await page.getByRole('button', { name: 'Buat link' }).click();
    await page.getByRole('dialog').getByRole('button', { name: 'Site' }).click();
    await page.getByRole('option', { name: 'Site Contoh C' }).click();
    await page.keyboard.press('Escape');
    await pilih(page, 'Departemen', 'HSE');
    await page.getByLabel('Batas jawaban').fill('1');
    await page.getByRole('dialog').getByRole('button', { name: 'Buat link' }).click();
    await expect(page.getByText('1 link dibuat')).toBeVisible();
    const alamat = new URL((await page.locator('tbody tr').first().getByText(/\/k\//).first().innerText()).trim()).pathname;

    const html = await (await request.get(alamat)).text();
    const { data } = JSON.parse(html.match(/id="data-isi">(.*?)<\/script>/s)[1]);
    const jawab = Object.fromEntries(data.tanya.map((q) => [q.kunci, { skala: '4', ganda: ['video'], ya_tidak: 'ya' }[q.jenis]]).filter(([, j]) => j));
    const hasil = await Promise.all(Array.from({ length: 6 }, () => request.post(alamat, { data: { kirim: crypto.randomUUID(), jawab } })));
    expect(hasil.map((r) => r.status()).sort()).toEqual([200, 403, 403, 403, 403, 403]);
    await page.reload();
    await expect(page.getByText('1 dari 1').first()).toBeVisible();
    await periksa(page, info, 'link');
});

test('mengenali karyawan dengan ID dan nama', async ({ page, browser, baseURL }, info) => {
    await masuk(page, 'super-admin');
    await page.goto('/admin/kuesioner?search=Safety+off+the+job');
    await page.getByRole('link', { name: 'Safety off the job (contoh)' }).first().click();
    await page.waitForURL(/builder/);
    await page.getByRole('button', { name: 'Lihat seperti di HP' }).click();
    const hp = page.frameLocator('iframe.b-hp');
    await hp.getByRole('button', { name: 'Mulai mengisi' }).click();
    await page.waitForTimeout(400);
    await periksa(page, info, 'pratinjau');
    await page.goto(page.url().replace(/builder.*/, 'link'));
    const alamat = new URL((await page.locator('tbody tr').first().getByText(/\/k\//).first().innerText()).trim()).pathname;

    const lain = await (await browser.newContext({ viewport: { width: 375, height: 760 }, baseURL })).newPage();
    await lain.goto(alamat);
    await lain.getByRole('button', { name: 'Mulai mengisi' }).click();
    await lain.getByLabel('ID karyawan').fill('1006');
    await lain.getByLabel('Nama').fill('Orang Lain');
    await lain.getByRole('button', { name: 'Lanjut' }).click();
    await expect(lain.getByRole('alert')).toContainText('tidak cocok');
    // 1006 adalah Foreman, jadi pertanyaan khusus pengawas ikut muncul.
    await lain.getByLabel('Nama').fill('wati contoh');
    await lain.getByRole('button', { name: 'Lanjut' }).click();
    await expect(lain.getByText('Pertanyaan 1 dari 3')).toBeVisible();
    await periksa(lain, info, 'isi-id');
});
