import { expect, masuk, periksa, test } from './alat.js';

test('halaman login dan pesan salahnya', async ({ page }, info) => {
    await page.goto('/');
    await expect(page.getByRole('heading', { level: 1 })).toHaveText('Masuk ke HSE Insight');
    await periksa(page, info, 'login');
    await page.getByLabel('Email').fill('tidak-ada@contoh.test');
    await page.getByLabel('Kata sandi').fill('salah');
    await page.getByRole('button', { name: 'Masuk' }).click();
    await expect(page.getByRole('alert')).toContainText('salah');
});

test('pembaca dashboard hanya melihat modulnya', async ({ page }, info) => {
    await masuk(page, 'viewer');
    await expect(page).toHaveURL(/\/hasil$/);
    await expect(page.getByRole('link', { name: 'Safety Maturity Level' })).toBeVisible();
    await expect(page.getByText('Evaluasi training')).toHaveCount(0);
    await periksa(page, info, 'dashboard');
    await page.getByRole('button', { name: 'Keluar' }).click();
    await expect(page).toHaveURL(/\/masuk$/);
});

test('assessor masuk ke halaman penilaian', async ({ page }, info) => {
    await masuk(page, 'assessor');
    await expect(page.getByRole('heading', { level: 1 })).toHaveText('Penilaian');
    await periksa(page, info, 'penilaian');
});

test('admin pusat membuka semua halaman admin', async ({ page }, info) => {
    await masuk(page, 'super-admin');
    for (const [alamat, judul] of [['', 'Ringkasan'], ['/site', 'Site'], ['/departemen', 'Departemen'], ['/jabatan', 'Jabatan'], ['/karyawan', 'Karyawan'], ['/pengguna', 'Pengguna'], ['/pengguna/buat', 'Buat pengguna'], ['/modul', 'Modul'], ['/kuesioner', 'Kuesioner'], ['/pengaturan', 'Pengaturan']]) {
        await page.goto(`/admin${alamat}`);
        await expect(page.getByRole('heading', { level: 1 })).toContainText(judul, { ignoreCase: true });
        await page.waitForLoadState('networkidle');
        await periksa(page, info, `admin${alamat.replaceAll('/', '-')}`);
    }
});

test('admin pusat menambah departemen lewat layar', async ({ page }, info) => {
    const nama = `Uji ${info.project.name} ${Date.now()}`;
    await masuk(page, 'super-admin');
    await page.goto('/admin/departemen');
    await page.getByRole('button', { name: /buat departemen/i }).click();
    await page.getByLabel('Nama departemen').fill(nama);
    await page.waitForTimeout(500); // animasi kotak dialog
    await periksa(page, info, 'tambah-departemen');
    await page.getByRole('dialog').getByRole('button', { name: 'Buat', exact: true }).click();
    await expect(page.getByRole('dialog')).toBeHidden();
    await page.getByRole('searchbox').fill(nama);
    await expect(page.getByRole('cell', { name: nama })).toBeVisible();
});
