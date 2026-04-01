import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import react from '@vitejs/plugin-react';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/sass/app.scss',
                'resources/js/app.js',
                'resources/js/spin.app.js',
            ],
            refresh: true,
        }),
        react(),
    ],
    build: {
    sourcemap: process.env.NODE_ENV === 'production' ? false : true, // Enable source map generation
},
});
