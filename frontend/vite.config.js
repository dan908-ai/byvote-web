import { defineConfig } from 'vite';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [tailwindcss()],
    server: { port: 5173 },
    build: {
        // Font kecil di-inline sebagai data URI tidak diizinkan oleh CSP font-src 'self'.
        assetsInlineLimit: 0,
    },
});
