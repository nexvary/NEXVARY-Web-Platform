import { test, expect } from '@playwright/test';

test('rejected login displays an accessible Arabic reason', async ({ page }, testInfo) => {
  await page.goto('/secure-access/login?lang=ar');
  await page.locator('input[name="email"]').fill(`missing-${testInfo.project.name}@example.test`);
  await page.locator('input[name="password"]').fill('invalid-test-password');
  await page.getByRole('button', { name: 'تسجيل الدخول الآمن', exact: true }).click();
  await expect(page.getByRole('alert')).toContainText('البريد الإلكتروني أو كلمة المرور غير صحيحة');
  await expect(page).toHaveURL(/secure-access\/login/);
  await page.screenshot({ path: `artifacts/screenshots/login-rejected-${testInfo.project.name}.png`, fullPage: true });
});

test('network failure displays a useful retry message', async ({ page }) => {
  await page.goto('/secure-access/login?lang=ar');
  await page.route('**/secure-access/login', route => route.request().method() === 'POST' ? route.abort('failed') : route.continue());
  await page.locator('input[name="email"]').fill('network-test@example.test');
  await page.locator('input[name="password"]').fill('invalid-test-password');
  await page.getByRole('button', { name: 'تسجيل الدخول الآمن', exact: true }).click();
  await expect(page.getByRole('alert')).toContainText('تعذر الاتصال بالخادم');
  await expect(page.getByRole('button', { name: 'تسجيل الدخول الآمن', exact: true })).toBeEnabled();
});
