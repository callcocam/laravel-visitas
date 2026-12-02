import vue from '@vitejs/plugin-vue';
import { fileURLToPath } from 'node:url';
import { defineConfig } from 'vitest/config';

export default defineConfig({
    plugins: [vue()],
    resolve: {
        alias: {
            '@/routes': fileURLToPath(new URL('./tests/js/stubs/routes', import.meta.url)),
            '@/visitas': fileURLToPath(new URL('./resources/js/visitas', import.meta.url)),
        },
    },
    test: {
        name: 'vue',
        environment: 'jsdom',
        globals: true,
        include: ['tests/js/vue/**/*.test.ts', 'tests/js/shared/**/*.test.ts'],
        setupFiles: ['tests/js/setup-vue.ts'],
    },
});
