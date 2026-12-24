import { expect, masuk, test } from './alat.js';

const panel = '.fi-dropdown-panel';

test('halaman pulih sendiri saat satu berkas skrip gagal dimuat', async ({ page }) => {
    await masuk(page, 'super-admin');
    let kali = 0;
    await page.route(/support\/support\.js/, (r) => (++kali === 1 ? r.abort() : r.continue()));
    page.removeAllListeners('pageerror');
    await page.goto('/admin/item-sml');
    await expect.poll(() => kali).toBe(2);
    await page.waitForLoadState('load');
    await expect(page.locator(panel).filter({ visible: true })).toHaveCount(0);
    await page.getByRole('button', { name: 'Filter' }).click();
    await expect(page.getByRole('button', { name: 'Terapkan' })).toBeVisible();
    await expect(page.locator('#gagal-muat')).toHaveCount(0);
});

test('halaman menjelaskan jika skrip tetap gagal, dan panel tidak terbuka sendiri', async ({ page }) => {
    await masuk(page, 'super-admin');
    page.removeAllListeners('pageerror');
    await page.route(/support\/support\.js/, (r) => r.fulfill({ contentType: 'application/javascript', body: '(() => { const x = ' }));
    await page.goto('/admin/item-sml');
    await expect(page.locator('#gagal-muat')).toBeVisible({ timeout: 20_000 });
    await expect(page.locator(panel).filter({ visible: true })).toHaveCount(0);
});

test('berkas tampilan dikecilkan dan disimpan browser', async ({ page, request }) => {
    await masuk(page, 'super-admin');
    await page.goto('/admin');
    const alamat = await page.locator('script[src*="support/support.js"]').getAttribute('src');
    const kepala = (await request.get(alamat)).headers();
    expect(kepala['content-encoding']).toBe('gzip');
    expect(kepala['cache-control']).toContain('immutable');
    expect((await request.get('/.htaccess')).headers()['cache-control'] ?? '').not.toContain('immutable');
});
