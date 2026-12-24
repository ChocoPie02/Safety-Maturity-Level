import { expect, masuk, periksa, test } from './alat.js';

test('mencari item SML dan membaca usulan perbaikannya', async ({ page }, info) => {
    await masuk(page, 'super-admin');
    await page.goto('/admin/item-sml');
    await periksa(page, info, 'item-daftar');
    await page.getByPlaceholder('Cari kode atau nama').fill('2.6.17');
    await page.getByRole('link', { name: '2.6.17' }).first().click();
    await expect(page.getByText('Usulan pengganti:')).toBeVisible();
    await periksa(page, info, 'item-usulan');
    await page.getByRole('button', { name: 'Ubah' }).click();
    await expect(page.getByLabel('Rubrik 1 (Dasar)')).toBeVisible();
    await page.waitForTimeout(500);
    await page.screenshot({ path: `test-results/layar/${info.project.name}-item-ubah.png` });
});

test('membaca standar sebagai assessor', async ({ page }, info) => {
    await masuk(page, 'assessor');
    await page.getByRole('link', { name: 'Baca standar penilaian SML' }).click();
    await page.getByLabel('Cari kode atau nama item').fill('4.3.1');
    await page.getByRole('button', { name: 'Cari' }).click();
    await page.getByText('4.3.1 Dasar pengembangan').click();
    await expect(page.getByText('Program Lingkungan Kerja dilaksanakan secara ad-hoc')).toBeVisible();
    await periksa(page, info, 'standar');
});

test('membuka riwayat perubahan', async ({ page }, info) => {
    await masuk(page, 'super-admin');
    await page.goto('/admin/riwayat-perubahan');
    await expect(page.getByText('Dari Excel').first()).toBeVisible();
    await periksa(page, info, 'riwayat');
});
