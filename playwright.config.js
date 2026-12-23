import { defineConfig } from '@playwright/test';

const alamat = process.env.UJI_ALAMAT ?? 'http://127.0.0.1:8099';

export default defineConfig({
    testDir: 'tests/layar',
    timeout: 45_000,
    workers: 2,
    reporter: 'list',
    use: { baseURL: alamat, locale: 'id-ID', actionTimeout: 8_000, navigationTimeout: 15_000 },
    projects: [
        { name: 'hp', use: { viewport: { width: 375, height: 760 }, hasTouch: true } },
        { name: 'laptop', use: { viewport: { width: 1280, height: 800 } } },
    ],
    webServer: process.env.UJI_ALAMAT ? undefined : {
        command: 'exec php -S 127.0.0.1:8099 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php',
        cwd: 'public',
        stderr: 'ignore',
        url: `${alamat}/up`,
        env: { PHP_CLI_SERVER_WORKERS: '4' },
    },
});
