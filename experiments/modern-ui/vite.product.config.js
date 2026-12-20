import { fileURLToPath } from 'node:url';
import { defineConfig } from 'vite';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [tailwindcss()],
    base: './',
    build: {
        outDir: fileURLToPath(new URL('../../public/build-modern/', import.meta.url)),
        emptyOutDir: true,
        manifest: 'manifest.json',
        rollupOptions: {
            input: fileURLToPath(new URL('./src/app.js', import.meta.url)),
        },
    },
});
