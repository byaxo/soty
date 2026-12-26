import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
    ],
    build: {
        // Sin recursos incrustados en base64: la CSP solo admite ficheros propios.
        assetsInlineLimit: 0,
    },
});
