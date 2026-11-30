import { defineConfig } from '@playwright/test';
import audit from './playwright.audit.config';

export default defineConfig({
  ...audit,
  testMatch: 'mail-center-drafts.spec.ts',
  projects: audit.projects?.filter(project => ['firefox', 'iphone-safari'].includes(project.name ?? '')),
  reporter: [['list']],
});
