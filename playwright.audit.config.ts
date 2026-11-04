import { defineConfig, devices } from '@playwright/test';
export default defineConfig({
  testDir: './tests/visual',
  testMatch: ['corporate-daylight.spec.ts', 'premium-refinement.spec.ts', 'project-showcase.spec.ts', 'navigation-integrity.spec.ts', 'admin-shell.spec.ts', 'public-locales.spec.ts'],
  timeout: 180_000,
  workers: 2,
  reporter: [['list'], ['html', { open: 'never' }]],
  use: { baseURL: 'https://localhost:8443', ignoreHTTPSErrors: true, trace: 'retain-on-failure', screenshot: 'only-on-failure' },
  projects: [
    { name: 'desktop', use: { ...devices['Desktop Chrome'] } },
    { name: 'android15', use: { ...devices['Pixel 9'] } },
    { name: 'firefox', use: { ...devices['Desktop Firefox'] } },
    { name: 'iphone-safari', use: { ...devices['iPhone 13'], browserName: 'webkit' } },
  ],
});
