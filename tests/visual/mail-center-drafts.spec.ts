import { expect, test } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';

test('owner can edit and delete a draft in the bilingual Mail Center', async ({ page }, info) => {
  test.skip(process.env.NEXVARY_VISUAL_TESTS !== '1', 'Disposable admin fixture required');
  const subject = 'Mail Center visual fixture ' + info.project.name;
  await page.goto('/secure-access/login?lang=en');
  await page.locator('input[name=email]').fill('mail-visual-' + info.project.name + '@example.test');
  await page.locator('input[name=password]').fill('visual-fixture-only-password');
  await page.getByRole('button', { name: 'Secure Sign In', exact: true }).click();
  await page.waitForURL(/secure-control/);

  await page.goto('/secure-control/mail-center?lang=en');
  const firstResponse = await page.request.get('/secure-control/mail-center');
  expect(firstResponse.headers()['cache-control']).toContain('no-store');
  await page.getByLabel('Recipients').fill('recipient@example.test');
  await page.getByLabel('CC', { exact: true }).fill('copy@example.test');
  await page.getByLabel('BCC', { exact: true }).fill('blind@example.test');
  await page.getByLabel('Subject').fill(subject);
  await page.getByLabel('Message').fill('Draft in English');
  await page.getByRole('button', { name: 'Save draft' }).click();
  await page.waitForURL(/\/mail-center\/drafts\/\d+$/);
  await page.getByLabel('Choose or drop one file').setInputFiles({
    name: 'draft-note.txt', mimeType: 'text/plain', buffer: Buffer.from('A private draft note'),
  });
  const attachment = page.getByRole('link', { name: /draft-note\.txt/ });
  await expect(attachment).toBeVisible();
  await page.getByRole('button', { name: 'Remove draft-note.txt' }).click();
  await expect(attachment).toHaveCount(0);

  await page.goto(page.url() + '?lang=ar');
  const workspace = page.getByRole('main');
  await expect(workspace).toHaveAttribute('dir', 'rtl');
  const accessibility = () => new AxeBuilder({ page }).include('main.mail-center')
    .withTags(['wcag2a', 'wcag2aa', 'wcag21aa']).analyze();
  await page.getByLabel('المظهر').selectOption('light');
  await expect(workspace).toHaveAttribute('data-theme', 'light');
  expect((await accessibility()).violations).toEqual([]);
  await page.getByLabel('المظهر').selectOption('dark');
  await expect(workspace).toHaveAttribute('data-theme', 'dark');
  expect((await accessibility()).violations).toEqual([]);
  await page.reload();
  await expect(workspace).toHaveAttribute('data-theme', 'dark');
  await expect(page.getByLabel('الرسالة')).toHaveValue('Draft in English');
  await expect(page.getByLabel('نسخة', { exact: true })).toHaveValue('copy@example.test');
  await expect(page.getByLabel('نسخة مخفية', { exact: true })).toHaveValue('blind@example.test');
  await page.getByLabel('الرسالة').fill('مسودة بالعربية');
  await page.getByRole('button', { name: 'حفظ المسودة' }).click();
  await expect(page.getByRole('status')).toHaveText('حُفظت المسودة.');
  await page.reload();
  await expect(page.getByLabel('الرسالة')).toHaveValue('مسودة بالعربية');
  await page.getByRole('link', { name: 'معاينة الخصوصية' }).click();
  await expect(page.getByRole('heading', { name: 'معاينة الخصوصية' })).toBeVisible();
  await page.getByRole('link', { name: 'أعدّ هوية إرسال نشطة' }).click();
  await expect(page.getByRole('heading', { name: 'هويات الإرسال' })).toBeVisible();
  await page.goBack();
  await page.getByRole('link', { name: 'تعديل المسودة' }).click();
  await expect(page.getByLabel('الرسالة')).toHaveValue('مسودة بالعربية');
  expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 2)).toBeTruthy();

  page.once('dialog', dialog => dialog.accept());
  await page.getByRole('button', { name: 'حذف المسودة' }).click();
  await expect(page.getByRole('link', { name: new RegExp(subject) })).toHaveCount(0);
  await expect(page.getByRole('heading', { name: 'كتابة مسودة' })).toBeVisible();
});


test('owner navigates linked Mail Center sections in the isolated QA console', async ({ page }, info) => {
  test.skip(process.env.NEXVARY_VISUAL_TESTS !== '1', 'Disposable admin fixture required');
  await page.goto('/secure-access/login?lang=en');
  await page.locator('input[name=email]').fill('mail-nav-' + info.project.name + '@example.test');
  await page.locator('input[name=password]').fill('visual-fixture-only-password');
  await page.getByRole('button', { name: 'Secure Sign In', exact: true }).click();
  await page.waitForURL(/secure-control/);
  await page.goto('/secure-control/mail-center?lang=en');
  await page.getByRole('link', { name: 'Mail accounts', exact: true }).click();
  await expect(page.getByRole('heading', { name: 'Mail accounts' })).toBeVisible();
  await expect(page.getByText('Provider setup required')).toHaveCount(2);
  await page.getByRole('button', { name: 'Make default' }).click();
  await expect(page.getByText('Default account', { exact: true })).toBeVisible();
  await page.getByRole('button', { name: /Disable account/ }).click();
  await expect(page.getByRole('button', { name: /Enable account/ })).toBeVisible();
  await page.getByRole('button', { name: /Enable account/ }).click();
  await expect(page.getByRole('button', { name: 'Make default' })).toBeVisible();
  await page.getByRole('link', { name: 'Drafts', exact: true }).click();
  await page.getByRole('link', { name: 'Inbox', exact: true }).click();
  await expect(page.getByRole('heading', { name: 'Inbox', level: 1, exact: true })).toBeVisible();
  await page.getByRole('link', { name: 'Isolated inbox message', exact: true }).click();
  await expect(page.getByRole('heading', { name: 'Isolated inbox message', level: 1, exact: true })).toBeVisible();
  await expect(page.getByText('<img src="https://example.test/blocked-pixel">')).toBeVisible();
  await expect(page.locator('img[src="https://example.test/blocked-pixel"]')).toHaveCount(0);
  await page.getByText('Provider message headers').click();
  await expect(page.getByText('No provider headers are available for this message.')).toBeVisible();
  await page.getByRole('link', { name: 'Inbox', exact: true }).click();
  await page.getByRole('link', { name: 'Drafts', exact: true }).click();
  await page.getByRole('link', { name: 'Outbox', exact: true }).click();
  await expect(page.getByRole('heading', { name: 'Outbox' })).toBeVisible();
  await expect(page.getByText('No messages in the outbox.')).toBeVisible();
  await page.getByRole('link', { name: 'Drafts', exact: true }).click();
  await page.getByRole('link', { name: 'Domains', exact: true }).click();
  await expect(page.getByRole('heading', { name: 'Mail domain verification' })).toBeVisible();
  await page.getByRole('link', { name: 'Drafts', exact: true }).click();
  await page.getByRole('link', { name: 'Statistics', exact: true }).click();
  await expect(page.getByRole('heading', { name: 'Mail statistics' })).toBeVisible();
  await expect(page.getByRole('meter')).toHaveCount(7);
  await page.getByRole('link', { name: 'Drafts', exact: true }).click();
  await page.getByRole('navigation', { name: 'Mail Center settings' }).getByRole('link', { name: 'Contacts', exact: true }).click();
  await expect(page.getByRole('heading', { name: 'Contacts', exact: true })).toBeVisible();
  await page.getByRole('link', { name: 'Templates', exact: true }).click();
  await expect(page.getByRole('heading', { name: 'Templates', exact: true })).toBeVisible();
  await page.getByRole('link', { name: 'Drafts', exact: true }).click();
});

test('owner reconfirms their password before disconnecting an isolated mailbox', async ({ page }, info) => {
  test.skip(process.env.NEXVARY_VISUAL_TESTS !== '1', 'Disposable admin fixture required');
  await page.goto('/secure-access/login?lang=en');
  await page.locator('input[name=email]').fill('mail-disconnect-' + info.project.name + '@example.test');
  await page.locator('input[name=password]').fill('visual-fixture-only-password');
  await page.getByRole('button', { name: 'Secure Sign In', exact: true }).click();
  await page.waitForURL(/secure-control/);
  await page.goto('/secure-control/mail-center/accounts?lang=en');
  await page.getByRole('button', { name: /Disable account/ }).click();
  await expect(page.getByRole('button', { name: 'Disconnect account' })).toBeVisible();
  page.once('dialog', dialog => dialog.accept());
  await page.getByRole('button', { name: 'Disconnect account' }).click();
  await expect(page.getByRole('heading', { name: 'Confirm your password' })).toBeVisible();
  await page.getByLabel('Password', { exact: true }).fill('visual-fixture-only-password');
  await page.getByRole('button', { name: 'Continue securely' }).click();
  await page.waitForURL(url => !url.pathname.endsWith('confirm-password'));
  await page.goto('/secure-control/mail-center/accounts?lang=en');
  page.once('dialog', dialog => dialog.accept());
  await page.getByRole('button', { name: 'Disconnect account' }).click();
  await expect(page.getByRole('alert')).toContainText('Local data was removed.');
  await expect(page.getByText('No accounts connected.')).toBeVisible();
});
