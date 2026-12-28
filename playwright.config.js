import { defineConfig, devices } from '@playwright/test';

// With BASE_URL the application already runs, see docker-compose.e2e.yml.
const baseURL = process.env.BASE_URL ?? 'http://127.0.0.1:8001';

export default defineConfig({
    testDir: 'tests/Browser',
    outputDir: 'test-results',
    // All tests share one application and database.
    workers: 1,
    forbidOnly: Boolean(process.env.CI),
    reporter: [['list'], ['html', { open: 'never' }]],
    use: {
        baseURL,
        locale: 'pl-PL',
        screenshot: 'only-on-failure',
        trace: 'retain-on-failure',
    },
    projects: [{ name: 'chromium', use: { ...devices['Desktop Chrome'] } }],
    webServer: process.env.BASE_URL ? undefined : {
        command: 'sh tests/Browser/serve.sh',
        url: `${baseURL}/up`,
        timeout: 60_000,
    },
});
