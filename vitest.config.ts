import vue from '@vitejs/plugin-vue';
import path from 'node:path';
import { defineConfig } from 'vitest/config';

export default defineConfig({
    plugins: [vue()],
    resolve: {
        alias: {
            '@': path.resolve(__dirname, 'resources/js'),
        },
    },
    test: {
        environment: 'happy-dom',
        setupFiles: ['resources/js/test/setup.ts'],
        include: ['resources/js/**/*.test.ts', 'vite/**/*.test.ts', 'scripts/**/*.test.ts'],
        coverage: {
            provider: 'v8',
            reporter: ['text', 'lcov'],
            // Regression floor, set just under the 2026-12 baseline
            // (statements 80.58 / branches 73.67 / functions 84.62 / lines 80.06).
            thresholds: {
                lines: 80,
                functions: 84,
                branches: 73,
                statements: 80,
            },
            include: ['resources/js/**/*.ts', 'vite/**/*.ts'],
            exclude: [
                'resources/js/**/*.test.ts',
                'resources/js/**/*.d.ts',
                'resources/js/app.ts',
                // Laravel Wayfinder output (generated, not hand-written source).
                'resources/js/actions/**',
                'resources/js/routes/**',
                'resources/js/wayfinder/**',
                'resources/js/pages/**',
                'resources/js/components/ui/**',
                'vite/**/*.test.ts',
            ],
        },
    },
});
