import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';

for (const locale of ['en', 'ar', 'tr', 'ru', 'de', 'it', 'es']) {
  test(`complete hero and real language picker ${locale}`, async ({ page }, info) => {
    await page.goto(`/${locale === 'en' ? '' : '?lang=' + locale}`, { waitUntil: 'networkidle' });
    await expect(page.locator('html')).toHaveAttribute('lang', locale);
    const hero = page.locator('.nc-hero-picture img');
    await expect(hero).toHaveCSS('object-fit', 'contain');
    expect(await hero.evaluate((img: HTMLImageElement) => img.complete && img.naturalWidth > 0)).toBeTruthy();
    const imageBox = (await hero.boundingBox())!;
    const headerBox = (await page.locator('.nc-header').boundingBox())!;
    const copyBox = (await page.locator('.nc-hero-copy').boundingBox())!;
    expect(headerBox.y + headerBox.height).toBeLessThanOrEqual(imageBox.y);
    expect(imageBox.y + imageBox.height).toBeLessThanOrEqual(copyBox.y + 1);
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 2)).toBeTruthy();
    const picker = page.locator('.nc-language-picker');
    await picker.locator('summary').click();
    await expect(picker.locator('a')).toHaveCount(7);
    await picker.locator('a[lang=de]').click();
    await expect(page).toHaveURL(/\?lang=de$/);
    await page.locator('.nc-footer a[href="/services?lang=de"]').click();
    await expect(page.locator('h1')).toContainText('Entwicklung');
    const result = await new AxeBuilder({ page }).withTags(['wcag2a','wcag2aa','wcag21aa']).analyze();
    expect(result.violations).toEqual([]);
    await page.goto(`/${locale === 'en' ? '' : '?lang=' + locale}`, { waitUntil: 'networkidle' });
    await page.screenshot({ path: `artifacts/screenshots/complete-building-${locale}-${info.project.name}.png`, fullPage: true });
  });
}
