import { defineConfig } from '@playwright/test';
import audit from './playwright.audit.config';

export default defineConfig({
  ...audit,
  testMatch: 'mail-center-drafts.spec.ts',
  workers: 1,
  expect: { timeout: 10_000 },
  projects: audit.projects?.filter(project => ['firefox', 'iphone-safari'].includes(project.name ?? '')),
  reporter: [['list']],
});
