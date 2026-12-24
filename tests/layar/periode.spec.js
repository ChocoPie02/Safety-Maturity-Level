import { expect, masuk, periksa, test } from './alat.js';

test('admin memeriksa periode dan target sampelnya', async ({ page }, info) => {
    await masuk(page, 'super-admin');
    await page.goto('/admin/periode');
    await expect(page.getByText('SML 2026').first()).toBeVisible();
    await periksa(page, info, 'periode-daftar');
    await page.getByText('SML 2026').first().click();
    await expect(page.getByRole('heading', { name: 'Tim penilai' })).toBeVisible();
    await periksa(page, info, 'periode-ringkasan');
    await page.goto(`${page.url()}/sampel`);
    await expect(page.getByText('Target belum terpenuhi')).toBeVisible();
    await periksa(page, info, 'periode-sampel');
});

test('admin membuat periode sampai target sampelnya muncul', async ({ page }, info) => {
    await masuk(page, 'site-admin');
    await page.goto('/admin/periode/buat');
    await page.getByLabel('Nama periode').fill(`Percobaan ${info.project.name}`);
    await periksa(page, info, 'periode-buat-1');
    await page.getByRole('button', { name: 'Selanjutnya' }).or(page.getByRole('button', { name: 'Berikutnya' })).first().click();
    await expect(page.getByText('Jenis penilaian')).toBeVisible();
    await page.getByRole('button', { name: 'Selanjutnya' }).or(page.getByRole('button', { name: 'Berikutnya' })).first().click();
    const nama = page.locator('input[id$=".nama"]:visible');
    await nama.nth(1).waitFor();
    await nama.nth(0).fill('Auditor Percobaan');
    await page.locator('input[id$=".no_registrasi"]:visible').nth(0).fill('COBA-1');
    await nama.nth(1).fill('Wakil Percobaan');
    await periksa(page, info, 'periode-buat-3');
    await page.getByRole('button', { name: 'Buat', exact: true }).click();
    await page.waitForURL(/\/sampel$/);
    await page.getByLabel('Cara menghitung').first().selectOption('semua');
    await periksa(page, info, 'periode-sampel-draf');
});

test('karyawan mengisi kuesioner SML dari HP', async ({ page, browser }, info) => {
    await masuk(page, 'super-admin');
    await page.goto('/admin/kuesioner?search=persepsi+SML');
    await page.getByText('Kuesioner persepsi SML').first().click();
    await page.goto(page.url().replace(/builder.*/, 'link'));
    const alamat = await page.getByText(/\/k\/[a-z0-9]{14}/).first().textContent();
    await periksa(page, info, 'sml-link');

    const hp = await (await browser.newContext({ viewport: { width: 390, height: 844 } })).newPage();
    await hp.goto(new URL(alamat.trim()).pathname);
    await hp.getByRole('button', { name: 'Mulai mengisi' }).click();
    const no = info.project.name === 'hp' ? ['1040', 'Lina Contoh 4'] : ['1043', 'Andi Contoh 5'];
    await hp.getByLabel('ID karyawan').fill(no[0]);
    await hp.getByLabel('Nama').fill(no[1]);
    await hp.getByRole('button', { name: 'Lanjut' }).click();
    await expect(hp.getByRole('heading', { name: 'Data umum' })).toBeVisible();
    for (const s of await hp.locator('select').all()) await s.selectOption({ index: 1 });
    await hp.getByRole('button', { name: 'Lanjut ke pertanyaan' }).click();
    const jumlah = +(await hp.locator('.hitung').textContent()).match(/dari (\d+)/)[1];
    expect([13, 17]).toContain(jumlah);
    for (let i = 1; i <= jumlah; i++) {
        await expect(hp.locator('.hitung')).toContainText(`Pertanyaan ${i} dari`);
        await hp.getByRole('radio').nth(i % 3 + 2).click();
    }
    await hp.getByRole('button', { name: 'Kirim jawaban' }).click();
    await expect(hp.getByRole('heading', { name: 'Jawaban terkirim' })).toBeVisible();
    await page.goto(page.url().replace(/link$/, 'jawaban'));
    await expect(page.getByRole('heading', { name: 'Kuesioner persepsi SML' })).toBeVisible();
    await periksa(page, info, 'sml-jawaban');
});
