import { defineConfig, devices } from '@playwright/test';
export default defineConfig({
  testDir: './tests/white-label', timeout: 90_000, retries: 1, workers: 1,
  reporter: [['list']],
  use: { baseURL: 'https://localhost:8443', ignoreHTTPSErrors: true, trace: 'retain-on-failure', screenshot: 'only-on-failure' },
  projects: [
    { name: 'desktop', use: { ...devices['Desktop Chrome'], viewport: { width: 1440, height: 1000 } } },
    { name: 'mobile', use: { ...devices['Pixel 9'] } },
  ],
});
