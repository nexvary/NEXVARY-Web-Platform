import { defineConfig, devices } from '@playwright/test';
import audit from './playwright.audit.config';
export default defineConfig({ ...audit, projects: [{ name: 'edge', use: { ...devices['Desktop Edge'], channel: 'msedge' } }] });
