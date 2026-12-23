import { expect, test as dasar } from '@playwright/test';

/** Aplikasi tidak boleh menghubungi situs lain, karena nama pengguna bisa ikut terkirim. */
export const test = dasar.extend({
    page: async ({ page, baseURL }, pakai) => {
        page.on('pageerror', (e) => { throw e; });
        page.on('request', (r) => {
            const { protocol, host } = new URL(r.url());
            if (protocol.startsWith('http')) expect.soft(host).toBe(new URL(baseURL).host);
        });
        await pakai(page);
    },
});
export { expect };

export const masuk = async (page, akun) => {
    await page.goto('/masuk');
    await page.getByLabel('Email').fill(`${akun}@contoh.test`);
    await page.getByLabel('Kata sandi').fill(process.env.UJI_SANDI);
    await page.getByRole('button', { name: 'Masuk' }).click();
    await page.waitForURL((u) => u.pathname !== '/masuk');
};

/** Layar tidak boleh melebar ke samping, lalu disimpan sebagai tangkapan layar. */
export const periksa = async (page, info, nama) => {
    expect(await page.evaluate(() => document.documentElement.scrollWidth - innerWidth)).toBeLessThanOrEqual(0);
    await page.screenshot({ path: `test-results/layar/${info.project.name}-${nama}.png`, fullPage: true });
};
