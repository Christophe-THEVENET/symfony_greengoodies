import { defineConfig } from 'vitest/config';

export default defineConfig({
    test: {
        environment: 'jsdom',
        include: ['tests/Front/**/*.test.js'],
        setupFiles: ['tests/Front/setup.js'],
        restoreMocks: true,
        unstubGlobals: true,
    },
});
