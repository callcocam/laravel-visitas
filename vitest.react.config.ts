import react from '@vitejs/plugin-react';
import { fileURLToPath } from 'node:url';
import { defineConfig } from 'vitest/config';

export default defineConfig({
    plugins: [react()],
    resolve: {
        alias: {
            '@/routes': fileURLToPath(new URL('./tests/js/stubs/routes', import.meta.url)),
            '@/visitas': fileURLToPath(new URL('./resources/js/visitas', import.meta.url)),
        },
    },
    test: {
        passWithNoTests: true,
        name: 'react',
        environment: 'jsdom',
        globals: true,
        include: ['tests/js/react/**/*.test.{ts,tsx}'],
        setupFiles: ['tests/js/setup-react.ts'],
    },
});
