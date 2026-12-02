import { defineConfig } from 'vitest/config';

export default defineConfig({
    test: { projects: ['vitest.vue.config.ts', 'vitest.react.config.ts'] },
});
