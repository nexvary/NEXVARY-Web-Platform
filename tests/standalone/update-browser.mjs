import assert from 'node:assert/strict';
import { URL } from "node:url";
import { chromium, devices, expect } from '@playwright/test';

const origin = new URL(process.env.NEXVARY_LAB_ORIGIN ?? 'https://localhost:18443');
assert.ok(origin.protocol === 'https:' && ['localhost', '127.0.0.1'].includes(origin.hostname), 'Use the isolated loopback fixture');
const releaseA = process.env.NEXVARY_LAB_VERSION_A ?? '2.0.0';
const releaseB = process.env.NEXVARY_LAB_VERSION_B ?? '2.0.1';
const additive = process.env.NEXVARY_LAB_EXPECT_SCHEMA_CHANGE === '1';
const browser = await chromium.launch({
  executablePath: process.env.NEXVARY_LAB_CHROMIUM || undefined,
});
const updates = '/secure-control/updates';
const password = 'fixture-only-password';

async function login(page, recoveryCode) {
  await page.goto('/secure-access/login');
  await expect(page.getByRole('heading', { name: 'NEXVARY Mail Center' })).toBeVisible();
  await page.getByLabel('Email').fill('fixture-owner@example.test');
  await page.locator('#login-password').fill(password);
  await page.getByRole('button', { name: 'Secure Sign In' }).click();
  await expect(page).toHaveURL(/two-factor-challenge$/);
  await page.getByRole('button', { name: 'Use recovery code' }).click();
  await page.getByLabel('Recovery code').fill(recoveryCode);
  await page.getByRole('button', { name: 'Verify' }).click();
  await expect(page).toHaveURL(/\/mail-center\/statistics$/);
}

async function assertInstalled(page, version) {
  await expect(page.getByRole('heading', { name: 'Installed version' }).locator('..')
    .getByText(version, { exact: true })).toBeVisible({ timeout: 45_000 });
  await expect.poll(async () => (await page.request.get('/health')).status()).toBe(200);
}

try {
  const desktop = await browser.newContext({ baseURL: origin.origin, ignoreHTTPSErrors: true });
  const page = await desktop.newPage();
  page.on('dialog', dialog => dialog.accept());
  await login(page, 'synthetic-browser-recovery');
  assert.equal((await page.request.get('/secure-control/content')).status(), 404);
  await page.goto(updates);
  await assertInstalled(page, releaseA);
  await page.getByRole('button', { name: 'Check for updates' }).click();
  await expect(page.getByRole('heading', { name: new RegExp(`Update available ${releaseB}`) })).toBeVisible({ timeout: 30_000 });

  await page.getByRole('button', { name: 'Install update' }).click();
  await expect(page.getByRole('heading', { name: 'Confirm your password' })).toBeVisible();
  await page.getByLabel('Password').fill(password);
  await page.getByRole('button', { name: 'Continue securely' }).click();
  await expect(page).toHaveURL(new RegExp(`${updates}$`));
  await page.getByRole('button', { name: 'Install update' }).click();
  await assertInstalled(page, releaseB);
  await expect(page.getByText(/Install · Operation complete/).first()).toBeVisible();
  await page.goto('/secure-control/mail-center');
  await expect(page.getByText('Standalone synthetic draft', { exact: true })).toBeVisible();
  await page.goto(updates);
  const rollback = page.getByRole('button', { name: 'Restore previous release' });
  if (additive) {
    await expect(rollback).toBeDisabled();
    await assertInstalled(page, releaseB);
  } else {
    await rollback.click();
    await assertInstalled(page, releaseA);
    await expect(page.getByText(/Rollback · Operation complete/).first()).toBeVisible();
    await page.goto('/secure-control/mail-center');
    await expect(page.getByText('Standalone synthetic draft', { exact: true })).toBeVisible();
  }
  await desktop.close();

  const mobile = await browser.newContext({ ...devices['Pixel 7'], baseURL: origin.origin, ignoreHTTPSErrors: true });
  const phone = await mobile.newPage();
  await login(phone, 'synthetic-mobile-recovery');
  await phone.goto('/secure-control/settings?lang=ar');
  await expect(phone.locator('html')).toHaveAttribute('dir', 'rtl');
  await expect(phone.getByRole('heading', { name: 'إدارة الخادم' })).toBeVisible();
  await phone.getByRole('button', { name: 'القائمة' }).click();
  await expect(phone.getByRole('dialog').getByRole('link', { name: 'التحديثات' })).toBeVisible();
  await expect(phone.getByRole('dialog').getByRole('link', { name: 'أعمالنا' })).toHaveCount(0);
  assert.ok(await phone.evaluate(() => globalThis.document.documentElement.scrollWidth <= globalThis.innerWidth), 'Mobile console fits viewport');
  const result = additive ? 'rollback correctly disabled after schema change' : `rollback to ${releaseA}`;
  console.log(`Browser verified signed ${releaseA} → ${releaseB}, ${result}, owner MFA, data preservation and Arabic mobile navigation.`);
} finally {
  await browser.close();
}
