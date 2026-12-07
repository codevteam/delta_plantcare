import fs from 'node:fs';
import path from 'node:path';
import { defineConfig } from 'vite';
import vue from '@vitejs/plugin-vue';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

const buildVersion = () => {
    const version = process.env.BUILD_VERSION?.trim() || `build-${new Date().toISOString().replace(/[-:.TZ]/g, '')}`;

    return {
        name: 'plantcare-build-version',
        generateBundle() {
            this.emitFile({ type: 'asset', fileName: 'version.txt', source: version });
        },
        writeBundle() {
            const template = fs.readFileSync(path.resolve('resources/sw.js'), 'utf8');
            fs.writeFileSync(path.resolve('public/sw.js'), template.replaceAll('__APP_VERSION__', version));
        },
    };
};

export default defineConfig({
    plugins: [
        buildVersion(),
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
            fonts: [
                bunny('Instrument Sans', {
                    weights: [400, 500, 600],
                }),
            ],
        }),
        vue(),
        tailwindcss(),
    ],
    server: {
        origin: 'http://localhost:15173',
        headers: {
            'Cross-Origin-Opener-Policy': 'same-origin',
            'Cross-Origin-Embedder-Policy': 'require-corp',
        },
        cors: {
            origin: ['http://localhost:18080', 'http://127.0.0.1:18080'],
        },
        hmr: {
            host: 'localhost',
            clientPort: 15173,
        },
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
    optimizeDeps: {
        exclude: ['@sqlite.org/sqlite-wasm'],
    },
});
