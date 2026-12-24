import { expect, masuk, periksa, test } from './alat.js';

test('admin menyusun dashboard di Builder lalu menerbitkannya', async ({ page }, info) => {
    await masuk(page, 'super-admin');
    await page.goto('/admin/kuesioner?search=Evaluasi');
    await page.getByText('Evaluasi training (contoh)').first().click();
    // Dua ukuran layar berjalan bersamaan, jadi masing-masing memakai salinannya sendiri.
    await page.goto('/admin/kuesioner?search=Evaluasi');
    const baris = page.getByRole('row', { name: /Evaluasi training \(contoh\)/ }).first();
    await baris.getByRole('button', { name: 'Lainnya' }).click();
    await page.getByRole('button', { name: 'Salin' }).or(page.getByRole('menuitem', { name: 'Salin' })).first().click();
    const nama = `Susun ${info.project.name} ${Date.now()}`;
    await page.getByLabel('Nama kuesioner').fill(nama);
    await page.getByRole('dialog').getByRole('button', { name: 'Salin' }).click();
    await page.waitForURL(/builder/);
    await page.getByRole('button', { name: /^Dashboard/ }).click();
    await expect(page.getByRole('heading', { name: 'Pratinjau draf' })).toBeVisible();
    await page.getByRole('button', { name: 'Tambah blok' }).click();
    const laci = page.getByRole('dialog');
    await laci.getByRole('radio', { name: 'Teks' }).check();
    await laci.getByLabel('Judul blok').fill('Catatan panitia');
    await laci.getByLabel('Isi').fill('Training berikutnya bulan depan.');
    await periksa(page, info, 'susun-blok');
    await laci.getByRole('button', { name: 'Simpan blok' }).click();
    await expect(page.locator('.b-soal strong', { hasText: 'Catatan panitia' })).toBeVisible();
    await page.locator('.b-soal li').last().getByRole('button', { name: 'Naik' }).click();
    await expect(page.locator('.b-soal li').last()).not.toContainText('Catatan panitia');
    await expect(page.frameLocator('.b-papan').getByRole('heading', { level: 1 })).toBeVisible();
    await periksa(page, info, 'susun-dashboard');
    await page.getByRole('button', { name: 'Publikasikan' }).click();
    await page.getByRole('alertdialog').getByRole('button', { name: 'Publikasikan' }).click();
    await expect(page.getByText('Sudah dipublikasikan.')).toBeVisible();
});

test('dashboard evaluasi training mengikuti saringan site', async ({ page }, info) => {
    await masuk(page, 'super-admin');
    await page.goto('/hasil/evaluasi-training');
    const daftar = page.getByRole('link', { name: 'Evaluasi training (contoh)' });
    if (await daftar.count()) await daftar.click();
    await expect(page.getByRole('heading', { level: 1 })).toHaveText('Evaluasi training (contoh)');
    // Uji lain bisa menambah jawaban pada saat yang sama, jadi jumlahnya paling sedikit 27.
    await expect(page.locator('.angka-besar').first()).toHaveText(/^(2[7-9]|[3-9]\d)$/);
    await periksa(page, info, 'dashboard-training');
    await page.locator('select[name=site]').selectOption({ label: 'Site Contoh A' });
    await expect(page.locator('.angka-besar').first()).toHaveText(/^1[2-9]$/);
    await expect(page.locator('main table')).not.toContainText('Site Contoh B');
});

test('pembaca site tidak bisa membuka data site lain', async ({ page }) => {
    await masuk(page, 'viewer');
    const jawab = await page.goto('/hasil/evaluasi-training');
    expect([200, 404]).toContain(jawab.status());
    await expect(page.locator('main')).not.toContainText('Site Contoh B');
});
