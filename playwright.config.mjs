import { defineConfig } from '@playwright/test';

export default defineConfig({
    testDir: './tests/e2e',
    outputDir: './tests/_output/e2e',
    workers: 1,
    forbidOnly: !!process.env.CI,
    timeout: 45000,
    reporter: 'line',
});
