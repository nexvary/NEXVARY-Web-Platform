import { expect, test } from '@playwright/test';
import jsQR from 'jsqr';

test('owner manages a real redirect and downloads a scannable short-link QR code', async ({ page }, info) => {
  test.skip(process.env.NEXVARY_VISUAL_TESTS !== '1', 'Disposable admin fixture required');
  test.setTimeout(150_000);
  const desktop = info.project.name === 'desktop';
  const slug = 'redirect-visual-' + info.project.name;
  const destination = 'https://www.iana.org/domains';
  const screenshot = (label: string) => page.screenshot({ path: 'artifacts/screenshots/redirect-manager-' + label + '.png', fullPage: true });
  await page.goto('/secure-access/login');
  await page.locator('input[name=email]').fill('visual-' + info.project.name + '@example.test');
  await page.locator('input[name=password]').fill('visual-fixture-only-password');
  await page.getByRole('button', { name: 'Secure Sign In', exact: true }).click();
  await page.waitForURL(/secure-control/);
  await page.goto('/secure-control/redirects?lang=en');
  await expect(page.getByRole('heading', { name: 'Redirect Manager' })).toBeVisible();

  const csrf = await page.request.post('/secure-control/redirects', {
    headers: { Origin: 'https://example.org', 'Sec-Fetch-Site': 'cross-site', Accept: 'application/json' },
    data: { slug: slug + '-csrf', destination, type: 302, active: true },
    maxRedirects: 0,
  });
  expect([403, 419]).toContain(csrf.status());

  await page.getByLabel('Short Path').fill(slug);
  await page.getByLabel('Destination URL').fill(destination);
  await page.getByLabel('Internal note (optional)').fill('Visual QA link');
  if (desktop) await screenshot('create');
  await page.getByRole('button', { name: 'Create redirect', exact: true }).click();
  const card = page.getByRole('article', { name: 'https://nexvary.com/' + slug });
  await expect(card).toBeVisible();
  await expect(card).toContainText('302');
  if (desktop) {
    await screenshot('en-desktop');
    await card.screenshot({ path: 'artifacts/screenshots/redirect-manager-card.png' });
  }

  const live = await page.request.get('/' + slug, { maxRedirects: 0 });
  expect(live.status()).toBe(302);
  expect(live.headers().location).toBe(destination);

  await card.getByRole('button', { name: 'Edit', exact: true }).click();
  const dialog = page.getByRole('dialog');
  await expect(dialog).toBeVisible();
  if (desktop) await screenshot('edit');
  await dialog.getByLabel('Destination URL').fill('https://www.iana.org/');
  await dialog.getByRole('button', { name: 'Save changes' }).click();
  await expect(dialog).not.toBeVisible();

  await card.getByRole('button', { name: 'QR Code', exact: true }).click();
  const qr = dialog.getByRole('img', { name: 'QR code for the short URL' });
  const pixels = await qr.evaluate(async image => {
    const img = image as HTMLImageElement;
    await img.decode();
    const canvas = document.createElement('canvas');
    canvas.width = img.naturalWidth;
    canvas.height = img.naturalHeight;
    const ctx = canvas.getContext('2d')!;
    ctx.drawImage(img, 0, 0);
    return { width: canvas.width, height: canvas.height, pixels: Array.from(ctx.getImageData(0, 0, canvas.width, canvas.height).data) };
  });
  expect(jsQR(Uint8ClampedArray.from(pixels.pixels), pixels.width, pixels.height)?.data).toBe('https://nexvary.com/' + slug);
  const download = page.waitForEvent('download');
  await dialog.getByRole('link', { name: 'Download SVG' }).click();
  expect((await download).suggestedFilename()).toBe(slug + '-qr.svg');
  if (desktop) await screenshot('qr');
  await dialog.getByRole('button', { name: 'Close' }).click();

  await page.goto('/secure-control/redirects?lang=ar');
  await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');
  await expect(card).toBeVisible();
  expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 2)).toBeTruthy();
  await screenshot(desktop ? 'ar-desktop' : 'ar-mobile');
  await card.getByRole('button', { name: 'حذف', exact: true }).click();
  await expect(dialog).toBeVisible();
  if (desktop) await screenshot('delete');
  await dialog.getByRole('button', { name: 'تأكيد الحذف' }).click();
  await expect(card).not.toBeVisible();
  expect((await page.request.get('/' + slug, { maxRedirects: 0 })).status()).toBe(404);
});
