import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';

// Uses normal authentication against a disposable, explicitly seeded QA database.
test('admin sidebar, multicolor assets, mobile drawer and RTL work together', async ({ page }, info) => {
  test.skip(process.env.NEXVARY_VISUAL_TESTS !== '1', 'Disposable admin fixture required');
  test.setTimeout(240_000);
  const errors: string[] = [];
  page.on('pageerror', error => errors.push(error.message));
  await page.goto('/secure-access/login');
  await page.locator('input[name=email]').fill(`visual-${info.project.name}@example.test`);
  await page.locator('input[name=password]').fill('visual-fixture-only-password');
  await page.getByRole('button', { name: 'Secure Sign In', exact: true }).click();
  await page.waitForURL(/secure-control/);
  await page.goto('/secure-control/users?lang=en', { waitUntil: 'networkidle' });
  await page.getByLabel('Name', { exact: true }).fill('Second QA Owner');
  await page.getByLabel('Email', { exact: true }).fill(`second-owner-${info.project.name}@example.test`);
  await page.getByLabel('Password', { exact: true }).fill('independent-fixture-password');
  await page.getByLabel('Confirm password', { exact: true }).fill('independent-fixture-password');
  await page.locator('form select').selectOption('owner');
  await page.getByLabel('Your current password', { exact: true }).fill('visual-fixture-only-password');
  await page.getByRole('checkbox').check();
  await page.getByRole('button', { name: 'Create account', exact: true }).click();
  await expect(page.locator('tbody')).toContainText(`second-owner-${info.project.name}@example.test`);
  const secondContext = await page.context().browser()!.newContext({ baseURL: new URL(page.url()).origin, ignoreHTTPSErrors: new URL(page.url()).origin === 'https://localhost:8443' });
  const secondPage = await secondContext.newPage();
  try {
    await secondPage.goto('/secure-access/login');
    await secondPage.locator('input[name=email]').fill(`second-owner-${info.project.name}@example.test`);
    await secondPage.locator('input[name=password]').fill('independent-fixture-password');
    await secondPage.getByRole('button', { name: 'Secure Sign In', exact: true }).click();
    await secondPage.waitForURL(/secure-control/);
    await expect(secondPage.locator('h1')).toContainText('Command Center');
  } finally { await secondContext.close(); }
  await page.goto('/secure-control/users?lang=ar', { waitUntil: 'networkidle' });
  await page.screenshot({ path: `artifacts/screenshots/owner-accounts-ar-${info.project.name}.png`, fullPage: true });
  for (const locale of ['en', 'ar']) {
    await page.goto(`/secure-control?lang=${locale}`, { waitUntil: 'networkidle' });
    await expect(page.locator('h1')).toContainText('Command Center');
    if (locale === 'ar') {
      await expect(page.locator('.nx-tool-card strong').first()).toHaveCSS('font-family', /NexvaryDiwani/);
      await page.evaluate(() => document.fonts.ready);
    }
    const originalViewport = page.viewportSize()!;
    if (info.project.name === 'desktop') await page.setViewportSize({ width: 1600, height: 1500 });
    await page.screenshot({ path: `artifacts/screenshots/owner-dashboard-${locale}-${info.project.name}.png`, fullPage: false });
    await page.setViewportSize(originalViewport);
    await page.goto(`/secure-control/updates?lang=${locale}`, { waitUntil: 'networkidle' });
    await expect(page.locator('html')).toHaveAttribute('dir', locale === 'ar' ? 'rtl' : 'ltr');
    const mobile = (page.viewportSize()?.width ?? 1440) < 1024;
    const sidebar = page.locator(mobile ? '.nx-admin-drawer' : '.nx-admin-sidebar');
    if (mobile) {
      const trigger = page.locator('.nx-admin-menu-toggle');
      await trigger.click();
      await expect(sidebar).toBeVisible();
      await page.keyboard.press('Escape');
      await expect(sidebar).not.toBeVisible();
      await expect(trigger).toBeFocused();
      await trigger.click();
    } else {
      await expect(sidebar).toBeVisible();
      expect(await sidebar.evaluate(node => getComputedStyle(node).position)).toBe('fixed');
      const box = await sidebar.boundingBox();
      expect(box?.width).toBe(264);
      if (locale === 'ar') expect(box!.x).toBeGreaterThan(500);
    }
    const links = sidebar.locator('.nx-admin-nav-group a');
    await expect(links).toHaveCount(20);
    await expect(sidebar.locator('[aria-current=page]')).toHaveAttribute('href', '/secure-control/updates');
    expect(await sidebar.evaluate(node => node.scrollWidth <= node.clientWidth + 1)).toBeTruthy();
    for (const icon of await sidebar.locator('.nx-admin-icon').all()) {
      expect(await icon.evaluate((img: HTMLImageElement) => img.complete && img.naturalWidth > 0)).toBeTruthy();
    }
    await page.screenshot({ path: `artifacts/screenshots/admin-menu-${locale}-${info.project.name}.png`, fullPage: true });
    await sidebar.locator('a[href="/secure-control/languages"]').click();
    await expect(page).toHaveURL(/secure-control\/languages/);
    await expect(page.locator('input[type=range]')).toHaveCount(0);
    await expect(page.getByRole('button', { name: /Deutsch/ })).toHaveAttribute('aria-pressed', 'true');
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 2)).toBeTruthy();
    await expect(page.locator('article').first()).toHaveCSS('opacity', '1');
    const result = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21aa']).analyze();
    expect(result.violations).toEqual([]);
    await page.screenshot({ path: `artifacts/screenshots/admin-languages-${locale}-${info.project.name}.png`, fullPage: true });
  }
  for (const locale of ['en', 'ar']) {
    for (const workspace of ['seo-intelligence', 'security-center', 'visitor-analytics', 'integrations', 'site-assessment', 'system-health', 'structured-data']) {
      const response = await page.goto(`/secure-control/${workspace}?lang=${locale}`, { waitUntil: 'networkidle' });
      expect(response?.status()).toBe(200);
      if (locale === 'ar') {
        await page.evaluate(async () => {
          await Promise.all([document.fonts.load('400 18px NexvaryKufi', 'نص عربي'), document.fonts.load('400 32px NexvaryDiwani', 'عنوان عربي')]);
          await document.fonts.ready;
        });
        await expect(page.locator('h1')).toHaveCSS('font-family', /NexvaryDiwani/);
      }

      await expect(page.locator('html')).toHaveAttribute('dir', locale === 'ar' ? 'rtl' : 'ltr');
      await expect(page).toHaveTitle(/NEXVARY/);
      expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 2)).toBeTruthy();
      const toolAccessibility = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21aa']).analyze();
      expect(toolAccessibility.violations).toEqual([]);
      await page.screenshot({ path: `artifacts/screenshots/corporate-tools-${workspace}-${locale}-${info.project.name}.png`, fullPage: true });
    }
  }
  for (const path of ['/', '/about', '/services', '/our-work', '/contact', '/apps', '/safescan', '/privacy', '/terms', '/research', '/cybersecurity', '/artificial-intelligence']) {
    const response = await page.goto(`${path}?lang=ar`, { waitUntil: 'networkidle' });
    expect(response?.status()).toBe(200);
    await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');
    await page.evaluate(async () => {
      for (const image of Array.from(document.images)) image.loading = 'eager';
      await Promise.all(Array.from(document.images).map(image => image.decode().catch(() => {})));
      await document.fonts.ready;
    });
    if (path === '/') {
      await expect(page.locator('link[href="/assets/silver-mesh.css"]')).toHaveCount(0);
      await expect(page.locator('body')).not.toHaveClass(/nx-silver-mesh/);
    } else {
      await expect(page.locator('body')).toHaveClass(/nx-silver-mesh/);
    }
    await page.screenshot({ path: `artifacts/screenshots/review-${path === '/' ? 'home' : path.slice(1)}-ar-${info.project.name}.png`, fullPage: true });
  }
  expect(errors).toEqual([]);
});
