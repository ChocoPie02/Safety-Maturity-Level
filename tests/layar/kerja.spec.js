import { expect, masuk, periksa, test } from './alat.js';

const keRincian = async (page, kode) => page.locator('#item button', { hasText: kode }).first().click();
const tersimpan = (page) => expect(page.locator('#keadaan')).toHaveText('Tersimpan.');

test('assessor mengirim observasi dengan foto', async ({ page }, info) => {
    // Akunnya berbeda supaya kedua ukuran layar tidak memakai draf yang sama.
    await masuk(page, info.project.name === 'hp' ? 'assessor' : 'site-admin');
    await page.goto('/kerja');
    await expect(page.getByRole('link', { name: /SML 2026/ })).toBeVisible();
    await page.getByRole('link', { name: /SML 2026/ }).click();
    await periksa(page, info, 'kerja-periode');
    await page.locator('section', { has: page.getByRole('heading', { name: 'Observasi' }) }).getByRole('button').click();
    await page.waitForURL(/kerja\/isian/);
    const alamat = page.url();
    await page.getByLabel('Lokasi').fill('Workshop');
    await periksa(page, info, 'kerja-daftar');
    await keRincian(page, '1.1.1');
    await page.getByRole('radio').nth(4).click();
    await expect(page.locator('#info')).toHaveClass(/aktif/);
    await page.locator('#foto').setInputFiles({ name: 'a.png', mimeType: 'image/png', buffer: await page.screenshot() });
    await expect(page.getByRole('img', { name: 'Foto bukti 1' })).toBeVisible();
    await page.getByRole('img', { name: 'Foto bukti 1' }).scrollIntoViewIfNeeded();
    await expect.poll(() => page.getByRole('img', { name: 'Foto bukti 1' }).evaluate((g) => g.naturalWidth)).toBeGreaterThan(0);
    await expect(page.locator('#info')).not.toHaveClass(/aktif/);
    await periksa(page, info, 'kerja-rincian');

    // Sinyal hilang saat mengetik: catatan tetap ada setelah halaman dibuka lagi.
    await page.context().setOffline(true);
    await page.getByRole('button', { name: 'Item berikutnya' }).click();
    await page.getByRole('radio').nth(3).click();
    await page.getByLabel('Catatan pengamatan').fill('Operator memakai APD lengkap');
    await expect(page.locator('#keadaan')).toContainText('sambungan terputus');
    await page.context().setOffline(false);
    await expect(page.locator('#keadaan')).toHaveText('Tersimpan.', { timeout: 15000 });
    await page.goto(alamat);
    await keRincian(page, '1.1.2');
    await expect(page.getByLabel('Catatan pengamatan')).toHaveValue('Operator memakai APD lengkap');
    if (info.project.name === 'hp') await page.getByRole('button', { name: 'Lihat semua item' }).click();
    await page.getByRole('button', { name: 'Kirim observasi' }).click();
    await expect(page.locator('#pesan-kirim')).toContainText('belum diisi');
    await page.getByRole('button', { name: 'Kirim observasi' }).click();
    await page.waitForURL(/kerja\/periode/);
    await expect(page.getByRole('link', { name: /Observasi.*Workshop/ }).first()).toBeVisible();
});

test('assessor meninjau dokumen dengan skor otomatis', async ({ page }, info) => {
    await masuk(page, 'assessor');
    await page.getByRole('link', { name: /SML 2026/ }).click();
    await page.getByRole('button', { name: /Buka tinjauan bersama/ }).first().click();
    await page.waitForURL(/kerja\/isian/);
    await periksa(page, info, 'dokumen-daftar');
    // Tiap ukuran layar memakai item sendiri, karena isiannya dipakai bersama.
    await keRincian(page, info.project.name === 'hp' ? '2.6.2' : '2.6.4');
    await page.getByLabel('Realisasi').fill('18');
    await page.getByLabel('Target').fill('20');
    if (info.project.name === 'hp') await page.getByLabel(/Sudah dipastikan/).check();
    await expect(page.locator('#hasil-angka')).toContainText('Skor otomatis: 4');
    await page.getByRole('button', { name: 'Tambah dokumen' }).click();
    await page.getByText('Tambahkan dokumen baru').click();
    await page.getByLabel('Judul', { exact: true }).fill(`Rekap kegiatan ${info.project.name}`);
    await page.getByLabel('Atau tautan ke dokumen').fill('https://contoh.test/rekap');
    await periksa(page, info, 'dokumen-tambah');
    await page.getByRole('button', { name: 'Simpan dan pakai' }).click();
    await expect(page.getByRole('link', { name: `Rekap kegiatan ${info.project.name}` })).toBeVisible();
    await tersimpan(page);
    await page.getByRole('radio').nth(2).click();
    await page.getByLabel('Alasan mengganti skor otomatis').fill('Sebagian tidak terdokumentasi');
    await tersimpan(page);
    await periksa(page, info, 'dokumen-rincian');
});

test('nilai audit SMKP mengisi banyak item', async ({ page }, info) => {
    await masuk(page, 'assessor');
    await page.getByRole('link', { name: /SML 2026/ }).click();
    await page.getByRole('link', { name: /Nilai audit SMKP/ }).click();
    await page.getByLabel('Elemen I, audit terakhir').fill('8,5');
    await periksa(page, info, 'dokumen-smkp');
    await page.getByRole('button', { name: 'Simpan nilai audit' }).click();
    await expect(page.getByRole('status')).toContainText('Nilai audit tersimpan');
});
