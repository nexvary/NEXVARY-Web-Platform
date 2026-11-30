import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';

for (const locale of ['en', 'ar', 'tr', 'ru', 'de', 'it', 'es']) {
  test(`complete hero and real language picker ${locale}`, async ({ page }, info) => {
    if (info.project.name === 'desktop') await page.setViewportSize({ width: 1920, height: 1080 });
    await page.goto(`/${locale === 'en' ? '' : '?lang=' + locale}`, { waitUntil: 'networkidle' });
    await expect(page.locator('html')).toHaveAttribute('lang', locale);
    const hero = page.locator('.nc-hero-picture img');
    await expect(hero).toHaveCSS('object-fit', 'contain');
    expect(await hero.evaluate((img: HTMLImageElement) => img.complete && img.naturalWidth > 0)).toBeTruthy();
    const imageBox = (await hero.boundingBox())!;
    const headerBox = (await page.locator('.nc-header').boundingBox())!;
    const copyBox = (await page.locator('.nc-hero-copy').boundingBox())!;
    expect(headerBox.y + headerBox.height).toBeLessThanOrEqual(imageBox.y);
    const sceneBox = (await page.locator('.nc-hero').boundingBox())!;
    if ((page.viewportSize()?.width ?? 0) > 1200) {
      // The copy belongs inside the scene; the image must never shrink into
      // a capped, centered postcard above a separate text block.
      const paintedWidth = await hero.evaluate((img: HTMLImageElement) => {
        const box = img.getBoundingClientRect();
        return Math.min(box.width, box.height * img.naturalWidth / img.naturalHeight);
      });
      expect(paintedWidth).toBeGreaterThanOrEqual(sceneBox.width * 0.74);
      expect(copyBox.y).toBeLessThan(imageBox.y + imageBox.height);
      expect(copyBox.y + copyBox.height).toBeGreaterThan(imageBox.y);
      expect(copyBox.x + copyBox.width).toBeLessThan(imageBox.x + imageBox.width * 0.3);
    } else {
      expect(imageBox.width).toBeGreaterThanOrEqual(sceneBox.width * 0.98);
      expect(imageBox.y + imageBox.height).toBeLessThanOrEqual(copyBox.y + 1);
    }
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 2)).toBeTruthy();
    const picker = page.locator('.nc-language-picker');
    await picker.locator('summary').click();
    await expect(picker.locator('a')).toHaveCount(7);
    await picker.locator('a[lang=de]').click();
    await expect(page).toHaveURL(/\?lang=de$/);
    await page.locator('.nc-footer a[href="/services?lang=de"]').click();
    await expect(page.locator('h1')).toContainText('Entwicklung');
    await expect(page.locator('.nc-footer .nc-footer-card').first()).toHaveCSS('display', 'flex');
    const result = await new AxeBuilder({ page }).withTags(['wcag2a','wcag2aa','wcag21aa']).analyze();
    expect(result.violations).toEqual([]);
    await page.goto(`/${locale === 'en' ? '' : '?lang=' + locale}`, { waitUntil: 'networkidle' });
    await page.screenshot({ path: `artifacts/screenshots/complete-building-${locale}-${info.project.name}.png`, fullPage: true });
  });
}

for (const locale of ['en', 'ar']) {
  test(`research archive is accessible and preserves language in filters (${locale})`, async ({ page }, info) => {
    const arabic = locale === 'ar';
    const response = await page.goto(arabic ? '/research?lang=ar' : '/research');
    expect(response?.status()).toBe(200);
    await expect(page.locator('html')).toHaveAttribute('dir', arabic ? 'rtl' : 'ltr');
    const main = page.getByRole('main');
    await expect(main.getByRole('heading', { level: 1 })).toHaveText(
      arabic ? 'الأبحاث والاستخبارات التقنية' : 'NEXVARY Research & Intelligence',
    );
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 2)).toBeTruthy();
    const audit = await new AxeBuilder({ page }).include('#main-content').withTags(['wcag2a', 'wcag2aa', 'wcag21aa']).analyze();
    expect(audit.violations).toEqual([]);
    await page.screenshot({ path: `artifacts/screenshots/research-${locale}-${info.project.name}.png`, fullPage: true });
    await main.getByRole('link', { name: arabic ? 'أنظمة الطائرات دون طيار' : 'Unmanned Aircraft Systems' }).click();
    const url = new URL(page.url());
    expect(url.searchParams.get('category')).toBe('uas');
    expect(url.searchParams.get('lang')).toBe(arabic ? 'ar' : null);
    await expect(main.getByText(arabic ? 'لا توجد منشورات مطابقة.' : 'No matching publications.')).toBeVisible();
  });
}
