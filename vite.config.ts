import { wayfinder } from '@laravel/vite-plugin-wayfinder';
import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';
import laravel from 'laravel-vite-plugin';
import { defineConfig, loadEnv } from 'vite';

export default defineConfig(({ mode }) => {
    const env = loadEnv(mode, process.cwd(), '');
    const appUrl = env.APP_URL ? new URL(env.APP_URL) : null;
    const hmrHost = appUrl?.hostname;

    return {
        server: {
            host: '0.0.0.0',
            port: 5173,
            strictPort: true,
            cors: true,
            ...(hmrHost ? {
                hmr: {
                    host: hmrHost,
                    clientPort: 5174,
                    protocol: 'wss',
                },
            } : {}),
        },
        plugins: [
            laravel({
                input: ['resources/js/app.ts'],
                ssr: 'resources/js/ssr.ts',
                refresh: true,
            }),
            tailwindcss(),
            vue({
                template: {
                    transformAssetUrls: {
                        base: null,
                        includeAbsolute: false,
                    },
                },
            }),
            ...(process.env.SKIP_WAYFINDER ? [] : [wayfinder({ formVariants: true })]),
        ],
    };
});
