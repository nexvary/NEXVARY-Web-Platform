import { expect, test } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { execFileSync } from 'node:child_process';
import { readFile } from 'node:fs/promises';

test('owner can edit and delete a draft in the bilingual Mail Center', async ({ page }, info) => {
  test.skip(process.env.NEXVARY_VISUAL_TESTS !== '1', 'Disposable admin fixture required');
  const subject = 'Mail Center visual fixture ' + crypto.randomUUID();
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
  await page.getByLabel('Message', { exact: true }).fill('Draft in English');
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
  await expect(page.getByLabel('الرسالة', { exact: true })).toHaveValue('Draft in English');
  await expect(page.getByLabel('نسخة', { exact: true })).toHaveValue('copy@example.test');
  await expect(page.getByLabel('نسخة مخفية', { exact: true })).toHaveValue('blind@example.test');
  await page.getByLabel('الرسالة', { exact: true }).fill('مسودة بالعربية');
  await page.getByRole('button', { name: 'حفظ المسودة' }).click();
  await expect(page.getByRole('status')).toHaveText('حُفظت المسودة.');
  await page.reload();
  await expect(page.getByLabel('الرسالة', { exact: true })).toHaveValue('مسودة بالعربية');
  await page.getByRole('link', { name: 'معاينة الخصوصية' }).click();
  await expect(page.getByRole('heading', { name: 'معاينة الخصوصية' })).toBeVisible();
  await page.getByRole('link', { name: 'أعدّ هوية إرسال نشطة' }).click();
  await expect(page.getByRole('heading', { name: 'هويات الإرسال' })).toBeVisible();
  await page.goBack();
  await page.getByRole('link', { name: 'تعديل المسودة' }).click();
  await expect(page.getByLabel('الرسالة', { exact: true })).toHaveValue('مسودة بالعربية');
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
  await page.getByText('Postmark · Send only', { exact: true }).click();
  await expect(page.getByLabel('Server API Token')).toHaveAttribute('type', 'password');
  await expect(page.getByRole('link', { name: 'Download my data' })).toHaveAttribute('href', /data-export$/);
  await expect(page.getByText('No successful sync yet', { exact: true })).toBeVisible();
  await page.getByRole('button', { name: 'Make default' }).click();
  await expect(page.getByText('Default account', { exact: true })).toBeVisible();
  const inboxLink = page.getByRole('link', { name: 'Open Inbox for mail-nav-' + info.project.name + '@example.test', exact: true });
  await expect(inboxLink).toBeVisible();
  await page.getByRole('button', { name: /Disable account/ }).click();
  await expect(page.getByRole('button', { name: /Enable account/ })).toBeVisible();
  await expect(inboxLink).toHaveCount(0);
  await page.getByRole('button', { name: /Enable account/ }).click();
  await expect(page.getByRole('button', { name: 'Make default' })).toBeVisible();
  await inboxLink.click();
  await expect(page).toHaveURL(/\/inbox\?account=\d+$/);
  await expect(page.getByRole('heading', { name: 'Inbox', level: 1, exact: true })).toBeVisible();
  await page.getByRole('link', { name: 'Isolated inbox message', exact: true }).click();
  await expect(page).toHaveURL(/\/inbox\/messages\/\d+$/);
  await expect(page.getByRole('heading', { name: 'Isolated inbox message', level: 1, exact: true })).toBeVisible();
  await expect(page.getByText('<img src="https://example.test/blocked-pixel">')).toBeVisible();
  await expect(page.locator('img[src="https://example.test/blocked-pixel"]')).toHaveCount(0);
  await page.getByText('Provider message headers').click();
  await expect(page.getByText('No provider headers are available for this message.')).toBeVisible();
  const conversation = page.getByRole('region', { name: 'Related messages' });
  await expect(conversation.getByRole('link', { name: 'Isolated related reply' })).toHaveAttribute('href', /inbox\/messages\/\d+$/);

  await page.getByRole('link', { name: 'Inbox', exact: true }).click();
  await page.getByRole('link', { name: 'Drafts', exact: true }).click();
  await page.getByRole('link', { name: 'Outbox', exact: true }).click();
  await expect(page.getByRole('heading', { name: 'Outbox' })).toBeVisible();
  await expect(page.getByText('No messages in the outbox.')).toBeVisible();
  await page.getByRole('link', { name: 'Sent', exact: true }).click();
  await expect(page.getByRole('heading', { name: 'Sent', exact: true })).toBeVisible();
  await expect(page.getByRole('link', { name: 'Sent', exact: true })).toHaveAttribute('aria-current', 'page');
  await page.getByRole('link', { name: 'Scheduled', exact: true }).click();
  await expect(page.getByText('No messages are scheduled.')).toBeVisible();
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

test('owner filters the unified inbox and opens the selected folder directory', async ({ page }, info) => {
  test.skip(process.env.NEXVARY_VISUAL_TESTS !== '1', 'Disposable admin fixture required');
  const address = 'mail-folder-' + info.project.name + '@example.test';
  await page.goto('/secure-access/login?lang=en');
  await page.locator('input[name=email]').fill(address);
  await page.locator('input[name=password]').fill('visual-fixture-only-password');
  await page.getByRole('button', { name: 'Secure Sign In', exact: true }).click();
  await page.waitForURL(/secure-control/);
  await page.goto('/secure-control/mail-center/inbox?lang=en');
  await page.getByLabel('Star status').selectOption('starred');
  await expect(page).toHaveURL(url => url.searchParams.get('star') === '1');
  await expect(page.getByRole('link', { name: 'Isolated related reply' })).toBeVisible();
  await expect(page.getByRole('link', { name: 'Isolated inbox message' })).toHaveCount(0);
  await page.getByText('Advanced search', { exact: true }).click();
  const subject = page.getByLabel('Subject contains');
  await subject.fill('RELATED REPLY');
  await page.getByLabel('Star status').selectOption('all');
  await expect(page).toHaveURL(url => !url.searchParams.has('star'));
  await page.getByLabel('Read status').selectOption('read');
  await expect(page).toHaveURL(url => url.searchParams.get('read') === 'read' && !url.searchParams.has('star'));
  await expect(page.getByRole('link', { name: 'Isolated related reply' })).toBeVisible();
  await expect(page.getByRole('link', { name: 'Isolated inbox message' })).toHaveCount(0);
  await expect(subject).toBeVisible();
  await expect(subject).toHaveValue('RELATED REPLY');
  await page.getByRole('button', { name: 'Search synchronized messages' }).click();
  await expect(page).toHaveURL(/search=[0-9A-Za-z]{32}/);
  expect(page.url()).not.toContain('RELATED');
  await expect(page.getByRole('link', { name: 'Isolated related reply' })).toBeVisible();
  await expect(page.getByLabel('Read status')).toHaveValue('read');
  await page.getByRole('button', { name: 'Clear search' }).click();
  await expect(page).not.toHaveURL(/search=/);
  await page.getByRole('combobox', { name: 'Mailbox', exact: true }).selectOption({ label: address });
  await expect(page.getByLabel('Read status')).toHaveValue('read');
  await page.getByRole('link', { name: 'Browse folders' }).click();
  await expect(page.getByRole('heading', { name: 'Mailbox labels' })).toBeVisible();
  await expect(page.getByRole('alert')).toContainText('folder list is unavailable');
});


test('owner must confirm a freshly reviewed draft when it changes in another tab', async ({ page }, info) => {
  test.skip(process.env.NEXVARY_VISUAL_TESTS !== '1', 'Disposable admin fixture required');
  await page.goto('/secure-access/login?lang=en');
  await page.locator('input[name=email]').fill('mail-preview-' + info.project.name + '@example.test');
  await page.locator('input[name=password]').fill('visual-fixture-only-password');
  await page.getByRole('button', { name: 'Secure Sign In', exact: true }).click();
  await page.waitForURL(/secure-control/);
  await page.goto('/secure-control/mail-center?lang=en');
  await page.getByLabel('Recipients').fill('preview-recipient@example.test');
  await page.getByLabel('Subject').fill('Isolated privacy preview');
  await page.getByLabel('Message', { exact: true }).fill('password: fixture-value-hide\n<img src="https://example.test/preview-pixel">');
  await page.getByRole('button', { name: 'Save draft' }).click();
  await page.getByRole('link', { name: 'Privacy preview', exact: true }).click();
  await expect(page.getByRole('heading', { name: 'Privacy preview' })).toBeVisible();
  await expect(page.getByText('fixture-value-hide', { exact: false })).toHaveCount(0);
  await expect(page.getByRole('status')).toContainText('may contain a credential');
  await expect(page.getByText('https://example.test/preview-pixel', { exact: true })).toHaveCount(2);
  await expect(page.locator('img[src="https://example.test/preview-pixel"]')).toHaveCount(0);
  const editUrl = await page.getByRole('link', { name: 'Edit draft' }).getAttribute('href');
  const editor = await page.context().newPage();
  try {
    await editor.goto(editUrl!);
    await editor.getByLabel('Subject').fill('Changed in a second tab');
    await editor.getByRole('button', { name: 'Save draft' }).click();
    await expect(editor.getByRole('status')).toHaveText('Draft saved.');
  } finally {
    await editor.close();
  }
  await page.getByRole('checkbox', { name: /authorize delivery/ }).check();
  await page.getByRole('button', { name: 'Queue delivery', exact: true }).click();
  await expect(page.getByRole('alert')).toContainText('The draft, sender or attachments changed.');
  await expect(page.getByRole('checkbox', { name: /authorize delivery/ })).not.toBeChecked();
  await page.getByRole('link', { name: 'Edit draft' }).click();
  page.once('dialog', dialog => dialog.accept());
  await page.getByRole('button', { name: 'Delete draft' }).click();
  await page.waitForURL(/\/mail-center$/);
});


test('owner saves and reviews Markdown and rich text with inactive links', async ({ page }, info) => {
  test.skip(process.env.NEXVARY_VISUAL_TESTS !== '1', 'Disposable admin fixture required');
  await page.goto('/secure-access/login?lang=en');
  await page.locator('input[name=email]').fill('mail-format-' + info.project.name + '@example.test');
  await page.locator('input[name=password]').fill('visual-fixture-only-password');
  await page.getByRole('button', { name: 'Secure Sign In', exact: true }).click();
  await page.waitForURL(/secure-control/);
  await page.goto('/secure-control/mail-center?lang=en');
  await page.getByLabel('Subject').fill('Formatted privacy preview');
  await page.getByLabel('Message format', { exact: true }).selectOption('markdown');
  const body = page.getByLabel('Message', { exact: true });
  await body.fill('');
  await page.getByRole('button', { name: 'Bold', exact: true }).click();
  await expect(body).toHaveValue('**Bold text**');
  await body.fill('**رسالة** and [notes](https://example.test/notes)\n\n![Photo](https://example.test/remotepixel)');
  await page.getByRole('button', { name: 'Save draft' }).click();
  await page.waitForURL(/\/mail-center\/drafts\/\d+$/);
  await page.reload();
  await expect(page.getByLabel('Message format', { exact: true })).toHaveValue('markdown');
  await page.getByRole('link', { name: 'Privacy preview', exact: true }).click();
  const formatted = page.locator('.mail-center__formatted');
  await expect(formatted.locator('strong')).toHaveText('رسالة');
  await expect(formatted.locator('p').first()).toHaveAttribute('dir', 'auto');
  await expect(formatted.getByRole('link')).toHaveCount(0);
  await expect(formatted.locator('img')).toHaveCount(0);
  await expect(page.getByText(/example\.test\/remotepixel/)).toHaveCount(0);
  await page.getByRole('link', { name: 'Edit draft' }).click();
  page.once('dialog', dialog => dialog.accept());
  await page.getByRole('button', { name: 'Delete draft' }).click();
  await page.waitForURL(/\/mail-center$/);

  await page.getByLabel('Subject').fill('Rich text privacy preview');
  await page.getByLabel('Message format', { exact: true }).selectOption('html');
  const rich = page.getByRole('textbox', { name: 'Message', exact: true });
  await rich.fill('رسالة');
  // Select the fixture text before exercising the actual formatting controls.
  await rich.selectText();
  await expect.poll(() => rich.evaluate(element => element.ownerDocument.getSelection()?.toString())).toBe('رسالة');
  await page.getByRole('button', { name: 'Bold', exact: true }).click();
  await page.getByRole('button', { name: 'Italic', exact: true }).click();
  await page.getByRole('button', { name: 'Underline', exact: true }).click();
  await expect(rich.locator('p').first().locator('strong')).toHaveText('رسالة');
  await expect(rich.locator('p').first().locator('u')).toHaveText('رسالة');
  await expect(rich.locator('p').first().locator('em')).toHaveText('رسالة');
  await page.getByRole('combobox', { name: 'Alignment' }).selectOption('center');
  await expect(rich.locator('p')).toHaveCSS('text-align', 'center');
  await page.getByRole('button', { name: 'Link', exact: true }).click();
  await page.getByLabel('Link URL').fill('data:text/plain,address');
  await page.getByRole('button', { name: 'Insert link' }).click();
  await expect(page.getByRole('alert')).toContainText('Enter a valid');
  await page.getByLabel('Link URL').fill('https://example.test/reference');
  await page.getByRole('button', { name: 'Insert link' }).click();
  await expect(rich.locator('a')).toHaveAttribute('href', 'https://example.test/reference');
  await rich.focus();
  await rich.evaluate(element => {
    const paragraph = element.querySelector('p');
    if (!paragraph) throw new Error('Missing editor paragraph');
    const selection = element.ownerDocument.getSelection();
    selection?.collapse(paragraph, paragraph.childNodes.length);
  });
  await rich.press('Enter');
  await expect(rich.locator('p')).toHaveCount(2);
  const pasteHandled = await rich.evaluate(element => {
    const data = new DataTransfer();
    data.setData('text/plain', ' clipboard text');
    data.setData('text/html', '<img src="https://example.test/clipboard-image" alt="clipboard markup">');
    const paste = new ClipboardEvent('paste', { bubbles: true, cancelable: true });
    Object.defineProperty(paste, 'clipboardData', { value: data });
    return !element.dispatchEvent(paste);
  });
  expect(pasteHandled).toBe(true);
  await expect(rich).toContainText('clipboard text');
  await expect(rich.locator('img')).toHaveCount(0);
  await page.getByRole('button', { name: 'Save draft' }).click();
  await page.waitForURL(/\/mail-center\/drafts\/\d+$/);
  await page.reload();
  await expect(page.getByLabel('Message format', { exact: true })).toHaveValue('html');
  await expect(rich.locator('a strong')).toHaveText('رسالة');
  await expect(rich.locator('a u')).toHaveText('رسالة');
  await expect(rich.locator('a em')).toHaveText('رسالة');
  await page.getByRole('link', { name: 'Privacy preview', exact: true }).click();
  await expect(formatted.locator('u').filter({ hasText: /^رسالة$/ })).toHaveText('رسالة');
  await expect(formatted.locator('p').first()).toHaveCSS('text-align', 'center');
  await expect(formatted.getByRole('link')).toHaveCount(0);
  await expect(formatted.locator('img')).toHaveCount(0);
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


test('owner can reuse a formatted template as an editable draft', async ({ page }, info) => {
  test.skip(process.env.NEXVARY_VISUAL_TESTS !== '1', 'Disposable admin fixture required');
  const title = 'Formatted template ' + crypto.randomUUID();
  await page.goto('/secure-access/login?lang=en');
  await page.locator('input[name=email]').fill('mail-template-' + info.project.name + '@example.test');
  await page.locator('input[name=password]').fill('visual-fixture-only-password');
  await page.getByRole('button', { name: 'Secure Sign In', exact: true }).click();
  await page.waitForURL(/secure-control/);
  await page.goto('/secure-control/mail-center/library/templates?lang=en');

  const template = page.locator('section').filter({ has: page.getByRole('heading', { name: 'New template', exact: true }) });
  await template.getByRole('combobox', { name: 'Category', exact: true }).selectOption('research');
  await template.getByRole('combobox', { name: 'Language', exact: true }).selectOption('ar');
  await template.getByRole('button', { name: 'Start from a sample' }).click();
  await expect(template.getByLabel('Subject', { exact: true })).toHaveValue('استفسار بحثي');
  await template.getByLabel('Template title', { exact: true }).fill(title);
  await template.getByLabel('Subject', { exact: true }).fill('Template subject');
  await template.getByRole('combobox', { name: 'Template format', exact: true }).selectOption('markdown');
  await template.getByRole('textbox', { name: 'Message', exact: true }).fill('**Reusable template**');
  await template.getByRole('button', { name: 'Save', exact: true }).click();
  await page.getByText(title, { exact: true }).click();
  await page.getByRole('link', { name: 'Compose with this template' }).click();
  await expect(page.getByLabel('Message format', { exact: true })).toHaveValue('markdown');
  await expect(page.getByLabel('Subject', { exact: true })).toHaveValue('Template subject');
  await expect(page.getByLabel('Message', { exact: true })).toHaveValue('**Reusable template**');
  await page.getByLabel('Message', { exact: true }).fill('**Edited draft**');
  expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 2)).toBeTruthy();
  await page.getByRole('button', { name: 'Save draft' }).click();
  await page.waitForURL(/\/mail-center\/drafts\/\d+$/);
  await expect(page.getByLabel('Message', { exact: true })).toHaveValue('**Edited draft**');
});


test('owner opens an editable reply from a cached inbox message', async ({ page }, info) => {
  test.skip(process.env.NEXVARY_VISUAL_TESTS !== '1', 'Disposable admin fixture required');
  await page.goto('/secure-access/login?lang=en');
  await page.locator('input[name=email]').fill('mail-correspondence-' + info.project.name + '@example.test');
  await page.locator('input[name=password]').fill('visual-fixture-only-password');
  await page.getByRole('button', { name: 'Secure Sign In', exact: true }).click();
  await page.waitForURL(/secure-control/);
  await page.goto('/secure-control/mail-center/inbox?lang=en');
  await page.getByRole('link', { name: 'Isolated inbox message', exact: true }).click();
  await page.getByRole('button', { name: 'Reply', exact: true }).click();
  await page.waitForURL(/\/mail-center\/drafts\/\d+$/);
  await expect(page.getByLabel('Recipients', { exact: true })).toHaveValue('sender@example.test');
  await expect(page.getByLabel('Subject', { exact: true })).toHaveValue('Re: Isolated inbox message');
  await expect(page.getByLabel('BCC', { exact: true })).toHaveValue('');
  await expect(page.getByLabel('Message', { exact: true })).toHaveValue('');
});


test('owner syncs, reads and forwards an attachment, then updates a later folder page', async ({ page }, info) => {
  test.skip(process.env.NEXVARY_VISUAL_MAIL_PROVIDER !== '1', 'Disposable Gmail simulation required');
  const requests: Record<string, number> = {};
  page.on('request', request => {
    const url = new URL(request.url());
    if (url.origin !== new URL(page.url()).origin || !url.pathname.includes('/mail-center')) return;
    const path = url.pathname.replace(/\/\d+(?=\/|$)/g, '/:id').replace(/\/[0-9a-f]{64}$/, '/:attachment');
    const key = request.method() + ' ' + path;
    requests[key] = (requests[key] ?? 0) + 1;
  });
  const address = 'mail-daily-' + info.project.name + '@example.test';
  await page.goto('/secure-access/login?lang=en');
  await page.locator('input[name=email]').fill(address);
  await page.locator('input[name=password]').fill('visual-fixture-only-password');
  await page.getByRole('button', { name: 'Secure Sign In', exact: true }).click();
  await page.waitForURL(/secure-control/);
  await page.goto('/secure-control/mail-center/inbox?lang=en');
  await page.getByRole('combobox', { name: 'Mailbox', exact: true }).selectOption({ label: address });
  const source = page.getByRole('link', { name: 'Daily workflow message', exact: true });
  await expect(source).toHaveCount(0);
  await page.getByRole('button', { name: 'Sync Inbox', exact: true }).click();
  await expect(source).toBeVisible();
  await page.getByRole('button', { name: 'Sync Inbox', exact: true }).click();
  await expect(page.getByRole('status')).toHaveText('Inbox synchronized.');
  await expect(source).toHaveCount(1);
  await source.click();
  await expect(page.getByText('Received through the owner Inbox.', { exact: true })).toBeVisible();
  if (process.env.NEXVARY_VISUAL_STANDALONE === '1') {
    await page.getByText('Provider message headers', { exact: true }).click();
    const exposure = page.getByRole('region', { name: 'Header privacy summary' });
    await expect(exposure.getByText('Authentication-Results', { exact: true })).toBeVisible();
    await expect(exposure.getByText('Received', { exact: true })).toBeVisible();
    await page.screenshot({ path: info.outputPath('standalone-provider-header-summary.png'), fullPage: true });
  }
  await expect(page.getByText(/Only supported files within Mail Center limits/)).toBeVisible();
  await expect(page.getByText('too-large.txt')).toHaveCount(0);

  const downloading = page.waitForEvent('download');
  await page.getByRole('link', { name: 'daily-note.txt', exact: true }).click();
  const download = await downloading;
  expect(download.suggestedFilename()).toBe('daily-note.txt');
  expect(await readFile(await download.path(), 'utf8')).toBe('Daily mailbox fixture attachment.\n');

  await page.getByRole('button', { name: 'Reply all', exact: true }).click();
  await expect(page.getByLabel('Recipients', { exact: true })).toHaveValue('reply@example.test');
  await expect(page.getByLabel('CC', { exact: true })).toHaveValue('copy@example.test');
  await expect(page.getByLabel('BCC', { exact: true })).toHaveValue('');
  await page.goBack();
  await page.getByRole('checkbox', { name: 'Include the listed attachments when forwarding' }).check();
  await page.getByRole('button', { name: 'Forward', exact: true }).click();
  await expect(page.getByLabel('Recipients', { exact: true })).toHaveValue('');
  await expect(page.getByLabel('Subject', { exact: true })).toHaveValue('Fwd: Daily workflow message');
  await expect(page.getByRole('link', { name: /daily-note\.txt/ })).toBeVisible();
  const sentSubject = 'Fwd: Daily workflow message ' + crypto.randomUUID();
  await page.getByLabel('Subject', { exact: true }).fill(sentSubject);
  await page.getByLabel('Recipients', { exact: true }).fill('recipient@example.test');
  await page.getByLabel('Message', { exact: true }).fill('Edited by the owner.');
  await page.getByRole('button', { name: 'Save draft', exact: true }).click();
  await expect(page.getByRole('status')).toHaveText('Draft saved.');
  await page.getByRole('link', { name: 'Privacy preview', exact: true }).click();
  await expect(page.getByText('Edited by the owner.', { exact: true })).toBeVisible();
  const queue = page.getByRole('button', { name: 'Queue delivery', exact: true });
  await expect(queue).toBeDisabled();
  await page.getByRole('checkbox', { name: /authorize delivery/ }).check();
  await queue.click();
  const delivery = page.getByRole('listitem').filter({ hasText: sentSubject });
  await expect(delivery).toContainText(/Queued|Accepted by the provider/);
  execFileSync('php', ['tests/Fixtures/mail-visual-provider.php']);
  await page.reload();
  await expect(delivery).toContainText('Accepted by the provider');

  await page.getByRole('link', { name: 'Drafts', exact: true }).click();
  await page.getByRole('main').getByRole('link', { name: 'Inbox', exact: true }).click();
  await page.getByRole('combobox', { name: 'Mailbox', exact: true }).selectOption({ label: address });
  await page.getByRole('link', { name: 'Browse folders' }).click();
  await expect(page.getByRole('heading', { name: 'Mailbox labels' })).toBeVisible();
  await page.getByRole('listitem').getByRole('link', { name: 'Inbox', exact: true }).click();
  const next = page.getByRole('link', { name: 'More messages', exact: true });
  if (['android15', 'iphone-safari'].includes(info.project.name)) {
    await next.waitFor();
    await page.goto(page.url() + '&lang=ar');
    await expect(page.getByRole('main')).toHaveAttribute('dir', 'rtl');
    await expect(page.getByRole('link', { name: 'مزيد من الرسائل', exact: true })).toBeVisible();
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 2)).toBeTruthy();
    await page.goto(page.url().replace('lang=ar', 'lang=en'));
  }
  await next.click();
  await expect(page.getByRole('link', { name: 'First message page', exact: true })).toBeVisible();
  await page.getByRole('link', { name: 'Older folder message', exact: true }).click();
  await page.getByRole('button', { name: 'Mark read', exact: true }).click();
  await expect(page.getByRole('button', { name: 'Mark unread', exact: true })).toBeVisible();
  await page.reload();
  await expect(page.getByRole('button', { name: 'Mark unread', exact: true })).toBeVisible();
  await page.getByRole('link', { name: 'Back to folder', exact: true }).click();
  const older = page.getByRole('listitem').filter({ hasText: 'Older folder message' });
  await expect(older).toBeVisible();
  await expect(older).not.toContainText('Unread');
  await older.getByRole('link').click();
  await page.getByRole('button', { name: 'Archive', exact: true }).click();
  await expect(page.getByRole('status')).toHaveText('The provider confirmed the message change.');
  await page.reload();
  await expect(older).toHaveCount(0);
  await page.getByRole('link', { name: 'Folder directory', exact: true }).click();
  await page.getByRole('link', { name: 'Archive', exact: true }).click();
  await expect(older).toBeVisible();
  await expect(older).not.toContainText('Unread');
  await info.attach('mail-center-archive', { body: await page.screenshot(), contentType: 'image/png' });
  await info.attach('mail-center-request-counts', { body: JSON.stringify(requests, null, 2), contentType: 'application/json' });

  await page.getByRole('main').getByRole('link', { name: 'Inbox', exact: true }).click();
  await page.clock.install();
  let retries = 0;
  await page.route('**/mail-center/inbox/*/sync*', async route => {
    retries += 1;
    await route.fulfill({ status: 429, headers: { 'Retry-After': '120' } });
  });
  await page.getByRole('button', { name: 'Sync Inbox', exact: true }).click();
  await expect(page.getByRole('alert')).toContainText('Request limit reached. Try again after');
  await page.clock.fastForward(119_000);
  await expect(page.getByRole('alert')).toBeVisible();
  await page.clock.fastForward(2_000);
  await expect(page.getByRole('alert')).toHaveCount(0);
  expect(retries).toBe(1);
});

test('Standalone owner creates a rich template and opens it in the composer', async ({ page }, info) => {
  test.skip(process.env.NEXVARY_VISUAL_STANDALONE !== '1', 'Disposable Standalone fixture required');
  const title = 'Rich template ' + crypto.randomUUID();
  await page.goto('/secure-access/login?lang=en');
  await page.locator('input[name=email]').fill('mail-template-' + info.project.name + '@example.test');
  await page.locator('input[name=password]').fill('visual-fixture-only-password');
  await page.getByRole('button', { name: 'Secure Sign In', exact: true }).click();
  await page.waitForURL(/secure-control/);
  await page.goto('/secure-control/mail-center/library/templates?lang=en');

  const form = page.getByRole('region', { name: 'New template', exact: true });
  await form.getByRole('combobox', { name: 'Language', exact: true }).selectOption('ar');
  await form.getByText('Professional template catalog', { exact: true }).click();
  await form.getByRole('combobox', { name: 'Catalog category', exact: true }).selectOption('university');
  await form.getByLabel('Search catalog').fill('كشف درجات رسمي');
  await expect(form.getByRole('combobox', { name: 'Catalog template', exact: true })).toHaveValue('transcript-request');
  const favorite = form.getByRole('button', { name: 'Favorite template' });
  if (await favorite.getAttribute('aria-pressed') === 'false') await favorite.click();
  await expect(favorite).toHaveAttribute('aria-pressed', 'true');
  await form.getByLabel('Favorites only').check();
  await expect(form.getByRole('combobox', { name: 'Catalog template', exact: true })).toHaveValue('transcript-request');
  await expect(form.locator('.mail-center__template-preview [data-mail-design="callout"]')).toBeVisible();
  await page.screenshot({ path: info.outputPath('standalone-catalog.png'), fullPage: true });
  await form.getByRole('button', { name: 'Edit this template', exact: true }).click();
  await expect(form.getByLabel('Subject', { exact: true })).toHaveValue('طلب كشف درجات رسمي');
  await form.getByLabel('Template title', { exact: true }).fill(title);
  await form.getByLabel('Subject', { exact: true }).fill('Research summary');
  await expect(form.getByRole('combobox', { name: 'Template format', exact: true })).toHaveValue('html');
  const editor = form.getByRole('textbox', { name: 'Message', exact: true });
  const heading = editor.locator('h2');
  await expect(heading).toHaveText('طلب كشف درجات رسمي');
  await editor.focus();
  const selectHeading = () => heading.evaluate(block => {
    const selection = block.ownerDocument.getSelection();
    if (!selection) throw new Error('Editor selection unavailable');
    const range = block.ownerDocument.createRange();
    range.selectNodeContents(block);
    selection.removeAllRanges();
    selection.addRange(range);
  });
  // Replace only the heading text, preserving the catalog structure across browser engines.
  await selectHeading();
  await page.keyboard.insertText('ملخص البحث');
  await expect(heading).toHaveText('ملخص البحث');
  await selectHeading();
  await expect.poll(() => editor.evaluate(element => element.ownerDocument.getSelection()?.toString())).toBe('ملخص البحث');
  await form.getByRole('button', { name: 'Bold', exact: true }).click();
  await expect(editor.locator('strong')).toHaveText('ملخص البحث');
  await form.getByRole('combobox', { name: 'Block appearance' }).selectOption('banner');
  await expect(editor.locator('h2')).toHaveAttribute('data-mail-design', 'banner');
  await form.getByText('Email preview', { exact: true }).click();
  await form.getByRole('combobox', { name: 'Preview layout', exact: true }).selectOption('mobile');
  await form.getByRole('button', { name: 'Render preview', exact: true }).click();
  const preview = form.locator('[data-layout="mobile"]');
  await expect(preview.locator('.mail-center__formatted strong')).toHaveText('ملخص البحث');
  await expect(preview).toHaveAttribute('dir', 'rtl');
  await expect(preview.locator('h2')).toHaveAttribute('data-mail-design', 'banner');
  await preview.getByText('Plain-text alternative', { exact: true }).click();
  const source = await readFile('resources/mail-center/professional-templates.tsv', 'utf8');
  const template = source.split('\n').map(line => line.split('\t')).find(fields => fields[1] === 'transcript-request');
  expect(template).toBeDefined();
  await expect(preview.locator('details p')).toHaveText(`ملخص البحث ${template?.[5]}`);
  await page.screenshot({ path: info.outputPath('standalone-template-preview.png'), fullPage: true });
  const editorId = await editor.getAttribute('id');
  await form.getByRole('button', { name: 'Save', exact: true }).click();

  const saved = page.locator('details').filter({ has: page.getByText(title, { exact: true }) });
  await saved.getByText(title, { exact: true }).click();
  const savedEditor = saved.getByRole('textbox', { name: 'Message', exact: true });
  await expect(savedEditor.locator('strong')).toHaveText('ملخص البحث');
  expect(await savedEditor.getAttribute('id')).not.toBe(editorId);

  await saved.getByLabel('Autosave edits').check();
  await saved.getByLabel('Subject', { exact: true }).fill('Research summary (autosaved)');
  await expect(saved.getByRole('status')).toHaveText('Template saved.');

  const [exported] = await Promise.all([
    page.waitForEvent('download'),
    saved.getByRole('link', { name: 'Export template JSON' }).click(),
  ]);
  const portable = await readFile(await exported.path());
  expect(JSON.parse(portable.toString()).template.mail_body).toContain('<strong>ملخص البحث</strong>');

  await saved.getByRole('link', { name: 'Compose with this template' }).click();
  await page.waitForURL(/\/mail-center\?template=\d+$/);
  await expect(page.getByLabel('Subject', { exact: true })).toHaveValue('Research summary (autosaved)');
  await expect(page.getByRole('textbox', { name: 'Message', exact: true }).locator('strong')).toHaveText('ملخص البحث');
  expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 2)).toBeTruthy();
  await page.goto('/secure-control/mail-center/library/templates?lang=en');
  await page.getByText('Import a template', { exact: true }).click();
  await page.getByLabel('Template JSON file').setInputFiles({
    name: 'nexvary-template.json', mimeType: 'application/json', buffer: portable,
  });
  await page.getByRole('button', { name: 'Import as a new copy' }).click();
  await expect(page.getByText('Template imported as a new copy.')).toBeVisible();
  await expect(page.getByText(title, { exact: true })).toHaveCount(2);
});

test('Standalone owner issues a link and a recipient opens it once', async ({ page, browser }, info) => {
  test.skip(process.env.NEXVARY_VISUAL_STANDALONE !== '1' || process.env.NEXVARY_VISUAL_CONFIDENTIAL !== '1',
    'Disposable Standalone confidential fixture required');
  await page.goto('/secure-access/login?lang=en');
  await page.locator('input[name=email]').fill('mail-template-' + info.project.name + '@example.test');
  await page.locator('input[name=password]').fill('visual-fixture-only-password');
  await page.getByRole('button', { name: 'Secure Sign In', exact: true }).click();
  await page.waitForURL(/secure-control/);
  await page.goto('/secure-control/mail-center?lang=en');
  await page.getByLabel('Subject', { exact: true }).fill('Synthetic confidential subject');
  await page.getByRole('combobox', { name: 'Message format', exact: true }).selectOption('markdown');
  await page.getByRole('textbox', { name: 'Message', exact: true }).fill('**Synthetic confidential text**');
  await page.getByRole('button', { name: 'Save draft' }).click();
  await page.waitForURL(/\/mail-center\/drafts\/\d+$/);
  await page.getByLabel('Choose or drop one file').setInputFiles({
    name: 'protected-fixture.txt', mimeType: 'text/plain', buffer: Buffer.from('synthetic confidential attachment'),
  });
  await expect(page.getByRole('link', { name: /protected-fixture\.txt/ })).toBeVisible();
  await page.getByText('Create a confidential reader link', { exact: true }).click();
  await page.getByRole('combobox', { name: 'Duration unit', exact: true }).selectOption('days');
  await page.getByLabel('Optional reader password').fill('fictional-reader-password');
  await page.getByRole('button', { name: 'Create link', exact: true }).click();
  await page.waitForURL(/\/mail-center\/confidential$/);
  const link = await page.getByRole('textbox', { name: /Copy this link/ }).inputValue();

  const recipient = await browser.newContext({ ignoreHTTPSErrors: true });
  const reader = await recipient.newPage();
  await reader.goto(link);
  await expect(reader.getByText('Synthetic confidential text')).toHaveCount(0);
  await expect(reader).toHaveURL(/\/confidential\/read$/);
  await reader.getByLabel('Password (if the sender provided one)').fill('fictional-reader-password');
  await reader.getByRole('button', { name: 'Open message', exact: true }).click();
  await expect(reader.locator('strong').getByText('Synthetic confidential text')).toBeVisible();
  await reader.screenshot({ path: info.outputPath('standalone-confidential-reader.png') });
  const [attachment] = await Promise.all([
    reader.waitForEvent('download'),
    reader.getByRole('button', { name: 'Download protected-fixture.txt', exact: true }).click(),
  ]);
  expect(attachment.suggestedFilename()).toBe('protected-fixture.txt');
  expect(await readFile(await attachment.path(), 'utf8')).toBe('synthetic confidential attachment');
  const retry = await recipient.newPage();
  await retry.goto(link);
  await retry.getByLabel('Password (if the sender provided one)').fill('fictional-reader-password');
  await retry.getByRole('button', { name: 'Open message', exact: true }).click();
  await expect(retry.getByText('This message is unavailable.')).toBeVisible();
  await recipient.close();
  await page.reload();
  await expect(page.getByText('Open limit reached').first()).toBeVisible();
});

test('Standalone owner cleans a PNG copy from the privacy preview', async ({ page }, info) => {
  test.skip(process.env.NEXVARY_VISUAL_STANDALONE !== '1', 'Disposable Standalone fixture required');
  await page.goto('/secure-access/login?lang=en');
  await page.locator('input[name=email]').fill('mail-preview-' + info.project.name + '@example.test');
  await page.locator('input[name=password]').fill('visual-fixture-only-password');
  await page.getByRole('button', { name: 'Secure Sign In', exact: true }).click();
  await page.waitForURL(/secure-control/);
  await page.goto('/secure-control/mail-center/identities?lang=en');
  await page.getByText(/Visual sender ·/).click();
  const makeDefault = page.getByRole('button', { name: 'Make mailbox default', exact: true });
  if (await makeDefault.count()) await makeDefault.click();
  await expect(page.getByText('Default for this mailbox', { exact: true })).toBeVisible();
  await page.reload();
  await page.getByText(/Visual sender ·/).click();
  await expect(page.getByText('Default for this mailbox', { exact: true })).toBeVisible();
  await page.goto('/secure-control/mail-center?lang=en');
  await page.getByLabel('Subject', { exact: true }).fill('Review synthetic PNG metadata');
  await page.getByRole('textbox', { name: 'Message', exact: true }).fill('Image review fixture');
  await page.getByRole('button', { name: 'Save draft' }).click();
  await page.getByLabel('Choose or drop one file').setInputFiles('tests/Fixtures/mail-privacy.png');
  await expect(page.getByRole('link', { name: /mail-privacy\.png/ })).toBeVisible();
  await page.getByRole('link', { name: 'Privacy preview', exact: true }).click();
  await expect(page.getByText('PNG metadata found · text, timestamp')).toBeVisible();
  await expect(page.getByText('synthetic-private-author')).toHaveCount(0);
  const consent = page.getByRole('checkbox', { name: 'Remove PNG text, EXIF and timestamps from a separate download.' });
  await expect(consent).not.toBeChecked();
  await consent.check();
  await page.screenshot({ path: info.outputPath('standalone-png-privacy.png'), fullPage: true });
  const [download] = await Promise.all([
    page.waitForEvent('download'),
    page.getByRole('button', { name: 'Download cleaned PNG copy' }).click(),
  ]);
  expect(download.suggestedFilename()).toBe('metadata-cleaned.png');
  const cleaned = await readFile(await download.path());
  expect(cleaned.includes('synthetic-private-author')).toBeFalsy();
  expect(cleaned.includes('IDAT')).toBeTruthy();
  await page.getByRole('link', { name: 'Edit draft' }).click();
  await expect(page.getByRole('link', { name: /mail-privacy\.png/ })).toBeVisible();
});

test('Standalone owner controls the three independent module switches', async ({ page }, info) => {
  test.skip(process.env.NEXVARY_VISUAL_STANDALONE !== '1', 'Disposable Standalone fixture required');
  await page.goto('/secure-access/login?lang=en');
  await page.locator('input[name=email]').fill('mail-template-' + info.project.name + '@example.test');
  await page.locator('input[name=password]').fill('visual-fixture-only-password');
  await page.getByRole('button', { name: 'Secure Sign In', exact: true }).click();
  await page.waitForURL(/secure-control/);
  await page.goto('/secure-control/mail-center?lang=en');
  await page.getByRole('link', { name: 'Modules', exact: true }).click();
  const sections = ['Professional templates', 'Privacy inspector', 'Confidential reader'];
  for (const name of sections) {
    const region = page.getByRole('region', { name, exact: true });
    const state = region.getByRole('status');
    const enabled = (await state.textContent()) === 'Enabled';
    await region.getByRole('button', { name: enabled ? 'Disable' : 'Enable', exact: true }).click();
    await expect(state).toHaveText(enabled ? 'Disabled' : 'Enabled');
    await page.reload();
    await expect(state).toHaveText(enabled ? 'Disabled' : 'Enabled');
    await region.getByRole('button', { name: enabled ? 'Enable' : 'Disable', exact: true }).click();
    await expect(state).toHaveText(enabled ? 'Enabled' : 'Disabled');
  }
  await page.goto('/secure-control/mail-center/modules?lang=ar');
  await expect(page.getByRole('main')).toHaveAttribute('dir', 'rtl');
  await expect(page.getByRole('heading', { name: 'وحدات مركز البريد' })).toBeVisible();
  expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 2)).toBeTruthy();
  await page.screenshot({ path: info.outputPath('standalone-modules-rtl.png'), fullPage: true });
});
