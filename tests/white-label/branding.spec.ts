import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';

for (const locale of ['en', 'ar']) {
  test(`independent brand, public routes and owner editor ${locale}`, async ({ page, request }, info) => {
    const suffix = locale === 'ar' ? '?lang=ar' : '';
    for (const path of ['/', '/about', '/services', '/research', '/contact', '/privacy', '/terms']) {
      const response = await page.goto(`${path}${suffix}`, { waitUntil: 'networkidle' });
      expect(response?.status()).toBe(200);
      await expect(page.locator('html')).toHaveAttribute('dir', locale === 'ar' ? 'rtl' : 'ltr');
      await expect(page.locator('h1')).toHaveCount(1);
      await expect(page.locator('body')).not.toContainText(/NEXVARY|نيكسفاري/i);
      expect(await page.locator('link[rel=canonical]').getAttribute('href')).toBe(`https://atlas.example${path}${suffix}`);
      expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 2)).toBeTruthy();
      const results = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21aa']).analyze();
      expect(results.violations).toEqual([]);
    }
    await page.goto(`/${suffix}`);
    await page.screenshot({ path: `artifacts/white-label/public-${locale}-${info.project.name}.png`, fullPage: true });
    await page.goto(`/secure-access/login?lang=${locale}`);
    await expect(page.locator('h1')).toContainText('Atlas Systems');
    await page.locator('input[name=email]').fill(`qa-${info.project.name}-${locale}@example.test`);
    await page.locator('input[name=password]').fill('disposable-white-label-password');
    await page.locator('button[type=submit]').click();
    await page.waitForURL(/secure-control/);
    await expect(page.locator('body')).not.toContainText(/NEXVARY|نيكسفاري/i);
    await page.goto(`/secure-control?lang=${locale}`, { waitUntil: 'networkidle' });
    const originalViewport = page.viewportSize()!;
    if (info.project.name === 'desktop') await page.setViewportSize({ width: 1600, height: 1500 });
    const mobileMenu = info.project.name !== 'desktop';
    if (mobileMenu) await page.locator('.nx-admin-menu-toggle').click();
    const ownerMenu = page.locator(mobileMenu ? '.nx-admin-drawer' : '.nx-admin-sidebar');
    const ownerLinks = ownerMenu.locator('.nx-admin-nav-group a');
    await expect(ownerLinks).toHaveCount(14);
    const rows = await ownerLinks.evaluateAll(nodes => nodes.map(node => {
      const rect = node.getBoundingClientRect();
      return { top: rect.top, bottom: rect.bottom, height: rect.height, display: getComputedStyle(node).display };
    }));
    for (let index = 0; index < rows.length; index++) {
      expect(rows[index].display).toBe('flex');
      expect(rows[index].height).toBeGreaterThanOrEqual(44);
      if (index > 0) expect(rows[index].top).toBeGreaterThanOrEqual(rows[index - 1].bottom);
    }
    expect(await ownerMenu.evaluate(node => node.scrollWidth <= node.clientWidth + 1)).toBeTruthy();
    await page.evaluate(() => new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve))));
    await page.screenshot({ path: `artifacts/white-label/owner-dashboard-${locale}-${info.project.name}.png`, fullPage: false });
    if (mobileMenu) await page.keyboard.press('Escape');
    await page.setViewportSize(originalViewport);
    await page.goto(`/secure-control/branding?lang=${locale}`, { waitUntil: 'networkidle' });
    await expect(page.locator('input[name=name]')).toHaveValue('Atlas Systems');
    await expect(page.locator('body')).not.toContainText(/NEXVARY|نيكسفاري/i);
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 2)).toBeTruthy();
    await page.screenshot({ path: `artifacts/white-label/editor-${locale}-${info.project.name}.png`, fullPage: true });
    await page.goto(`/secure-control/seo-intelligence?lang=${locale}`, { waitUntil: 'networkidle' });
    await expect(page.locator('html')).toHaveAttribute('dir', locale === 'ar' ? 'rtl' : 'ltr');
    await page.locator('form button').click();
    await expect(page.locator('.finding')).toHaveCount(14);
    await expect(page.locator('body')).not.toContainText(/NEXVARY|نيكسفاري/i);
    await expect(page.locator('.intelligence-icon img')).toBeVisible();
    expect(await page.locator('.intelligence-icon img').evaluate((img: HTMLImageElement) => img.complete && img.naturalWidth > 0)).toBeTruthy();
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 2)).toBeTruthy();
    const seoAccessibility = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21aa']).analyze();
    expect(seoAccessibility.violations).toEqual([]);
    await page.screenshot({ path: `artifacts/white-label/seo-${locale}-${info.project.name}.png`, fullPage: true });
    await page.goto(`/secure-control/security-center?lang=${locale}`, { waitUntil: 'networkidle' });
    await expect(page.locator('html')).toHaveAttribute('dir', locale === 'ar' ? 'rtl' : 'ltr');
    await expect(page.locator('body')).toContainText('unconfigured');
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 2)).toBeTruthy();
    const securityAccessibility = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21aa']).analyze();
    expect(securityAccessibility.violations).toEqual([]);
    await page.screenshot({ path: `artifacts/white-label/security-${locale}-${info.project.name}.png`, fullPage: true });
    for (const workspace of ['visitor-analytics', 'integrations', 'site-assessment', 'system-health', 'structured-data']) {
      await page.goto(`/secure-control/${workspace}?lang=${locale}`, { waitUntil: 'networkidle' });
      await expect(page.locator('html')).toHaveAttribute('dir', locale === 'ar' ? 'rtl' : 'ltr');
      await expect(page.locator('h1')).toHaveCount(1);
      await expect(page.locator('body')).not.toContainText(/NEXVARY|نيكسفاري/i);
      expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 2)).toBeTruthy();
      const accessibility = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21aa']).analyze();
      expect(accessibility.violations).toEqual([]);
      await page.screenshot({ path: `artifacts/white-label/${workspace}-${locale}-${info.project.name}.png`, fullPage: true });
    }
    await page.goto(`/secure-control/visitor-analytics?lang=${locale}`, { waitUntil: 'networkidle' });
    await expect(page.locator('.setting-card')).toHaveCount(6);
    for (const card of await page.locator('.setting-card').all()) {
      const checkbox = card.locator('input[type=checkbox]');
      await expect(checkbox).toBeVisible();
      const box = await checkbox.boundingBox();
      expect(box?.width).toBeGreaterThanOrEqual(20);
      expect(box?.height).toBeGreaterThanOrEqual(20);
      expect(await card.locator('img').evaluate((img: HTMLImageElement) => img.complete && img.naturalWidth > 0)).toBeTruthy();
    }
    const policy = page.locator('form[action$="/visitor-analytics/policies"]');
    const policyTarget = info.project.name === 'desktop' ? '198.51.100.24' : '198.51.100.25';
    await policy.locator('[name=target]').fill(policyTarget);
    await policy.locator('[name=reason]').fill('Disposable browser policy');
    await policy.locator('button').click();
    await expect(page.locator('body')).toContainText(policyTarget);
    const revoke = page.locator('h3').filter({ hasText: policyTarget }).locator('..').locator('form[action$="/revoke"]');
    await revoke.locator('button').click();
    await expect(page.locator('h3').filter({ hasText: policyTarget })).toHaveCount(0);
    const settings = page.locator('form[action$="/visitor-analytics/settings"]');
    for (const flag of ['scheduled_network', 'scheduled_providers', 'scheduled_dependencies']) await settings.locator(`input[type=checkbox][name=${flag}]`).check();
    await settings.locator('button').click();
    for (const flag of ['scheduled_network', 'scheduled_providers', 'scheduled_dependencies']) {
      await expect(settings.locator(`input[type=checkbox][name=${flag}]`)).toBeChecked();
      await settings.locator(`input[type=checkbox][name=${flag}]`).uncheck();
    }
    await settings.locator('button').click();
    expect((await request.get('/safescan')).status()).toBe(404);
  });
}
