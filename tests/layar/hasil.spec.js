import { expect, masuk, periksa, test } from './alat.js';

test('pembaca dashboard membaca hasil dari skor sampai rubriknya', async ({ page }, info) => {
    await masuk(page, 'viewer');
    await page.goto('/hasil/sml');
    await expect(page.getByText('SML 2025').first()).toBeVisible();
    await periksa(page, info, 'hasil-daftar');
    await page.getByRole('link', { name: /SML 2025/ }).first().click();
    await expect(page.getByRole('heading', { name: /berada di kategori/ })).toBeVisible();
    await expect(page.getByText('Unduh Excel')).toHaveCount(0);
    await expect(page.getByText('Ubah program')).toHaveCount(0);
    await periksa(page, info, 'hasil-periode');
    const [unduhan] = await Promise.all([page.waitForEvent('download'), page.getByRole('link', { name: 'Unduh PDF' }).click()]);
    expect(unduhan.suggestedFilename()).toMatch(/^sml-.*\.pdf$/);
    await page.getByRole('link', { name: /4\.10/ }).click();
    await expect(page.getByRole('heading', { level: 1 })).toContainText('4.10');
    await page.locator('details').first().locator('summary').first().click();
    await page.getByText('Rubrik yang dipakai').first().click();
    await periksa(page, info, 'hasil-parameter');
});

test('admin melihat tren, perbandingan, dan mengubah program', async ({ page }, info) => {
    await masuk(page, 'super-admin');
    await page.goto('/hasil/sml');
    await page.getByRole('link', { name: /SML 2026/ }).last().click();
    await expect(page.getByRole('heading', { name: 'Tren Site Contoh B' })).toBeVisible();
    const program = page.locator('li[id^=program-]').nth(info.project.name === 'hp' ? 0 : 1);
    await program.getByText('Ubah program').click();
    await program.getByLabel('Penanggung jawab').fill('Kepala Teknik Contoh');
    await program.getByLabel('Tenggat').fill('2027-03-01');
    await program.getByLabel('Status').selectOption({ index: 1 });
    await periksa(page, info, 'hasil-program');
    await program.getByRole('button', { name: 'Simpan program' }).click();
    await expect(page.getByText('Program tersimpan.')).toBeVisible();
    await expect(program.getByText('Kepala Teknik Contoh').first()).toBeVisible();
    await expect(page.getByRole('link', { name: 'Unduh Excel' })).toBeVisible();
    await periksa(page, info, 'hasil-admin');
});
