
import { defineConfig } from 'vite';
import tailwindcss from '@tailwindcss/vite';
import { fileURLToPath } from 'node:url';

export default defineConfig({
    plugins: [
        tailwindcss()
    ],
    publicDir: false,

    build: {
        outDir: 'public/assets',
        emptyOutDir: false,

        rollupOptions: {
            input: fileURLToPath(
                new URL('./src/style/style.css', import.meta.url)
            ),

            output: {
                assetFileNames: 'style.css'
            }
        }
    }
});
