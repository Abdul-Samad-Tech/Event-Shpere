import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import path from 'path';
import { fileURLToPath } from 'url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const modulesPath = path.resolve(__dirname, 'node_modules');

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/css/landing.css',
                'resources/css/filament/admin/theme.css',
                'resources/js/app.js',
                'resources/js/welcome.js',
            ],
            refresh: [
                'resources/views/**',
                'resources/css/**',
                'resources/js/**',
            ],
        }),
    ],
    resolve: {
        preserveSymlinks: true,
        alias: {
            sweetalert2: path.join(modulesPath, 'sweetalert2'),
            aos: path.join(modulesPath, 'aos'),
            'html5-qrcode': path.join(modulesPath, 'html5-qrcode'),
            'laravel-echo': path.join(modulesPath, 'laravel-echo'),
            'pusher-js': path.join(modulesPath, 'pusher-js'),
            axios: path.join(modulesPath, 'axios'),
        },
    },
});
