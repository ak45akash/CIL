import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';
import { existsSync } from 'node:fs';
import { homedir } from 'node:os';
import { resolve } from 'node:path';

// Locally the Composer vendor dir lives off the exFAT drive (see CLAUDE.md); on servers it is ./vendor.
const vendorDir = process.env.COMPOSER_VENDOR_DIR
    ?? (existsSync(resolve('vendor/filament')) ? resolve('vendor') : resolve(homedir(), '.cil-india-deps/vendor'));

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/css/filament/admin/theme.css'],
            refresh: true,
        }),
        tailwindcss(),
    ],
    resolve: {
        alias: {
            'filament-vendor': vendorDir,
        },
    },
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**', '**/._*'],
        },
    },
});
