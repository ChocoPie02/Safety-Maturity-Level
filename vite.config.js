import tailwindcss from '@tailwindcss/vite';
import laravel from 'laravel-vite-plugin';
import { defineConfig } from 'vite';

export default defineConfig({
    plugins: [laravel({ input: ['resources/css/app.css', 'resources/css/isi.css', 'resources/css/admin.css', 'resources/js/isi.js', 'resources/js/qr.js', 'resources/js/kerja.js'], refresh: true }), tailwindcss()],
    server: { watch: { ignored: ['**/storage/framework/views/**'] } },
});
