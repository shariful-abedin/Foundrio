import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/js/portal.js'],
            refresh: true,
            // Fonts are downloaded at build time and served from /build, so
            // visitors never make requests to a third-party font CDN.
            fonts: [
                bunny('Archivo', {
                    weights: [400, 500, 600],
                    preload: [{ weight: 500 }],
                }),
                bunny('Inter', {
                    weights: [400, 500, 600],
                    preload: [{ weight: 400 }],
                }),
                bunny('Instrument Serif', {
                    weights: [400],
                    styles: ['italic'],
                    preload: false,
                }),
            ],
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
