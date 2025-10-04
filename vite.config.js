
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import path from 'path';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/telegram-auth/app.scss',
                'resources/js/telegram-auth/app.js',

            ],
            refresh: true,
        }),
    ],
    resolve: {
            alias: {
                '@': path.resolve(__dirname, 'resources'),
                '@telegram-auth': path.resolve(__dirname, 'resources/js/telegram-auth'),
                '@css': path.resolve(__dirname, 'resources/css'),
            },
        },
        build: {
            rollupOptions: {
                output: {
                    manualChunks: {
                        // Розділяємо vendor бібліотеки
                        'telegram-vendor': ['bootstrap'],

                        // Розділяємо Telegram Auth модулі
                        'telegram-auth-core': [
                            'resources/js/telegram-auth/telegram-integration.js',
                            'resources/js/telegram-auth/ui-helpers.js'
                        ],
                        'telegram-auth-forms': [
                            'resources/js/telegram-auth/form-handler.js',
                            'resources/js/telegram-auth/validation.js'
                        ],
                    },
                },
            },
        },
        css: {
            preprocessorOptions: {
                scss: {
                    additionalData: `
                        @import "resources/css/telegram-auth/themes/_telegram-light.scss";
                        @import "resources/css/telegram-auth/themes/_telegram-dark.scss";
                    `,
                },
            },
        },
        server: {
            hmr: {
                host: 'localhost',
            },
        },
});
