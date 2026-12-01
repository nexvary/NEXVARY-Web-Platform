import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { type FormEvent, lazy, Suspense, useRef, useState } from 'react';
import { AdminNav } from '../../../components/admin/admin-nav';
import { MailCenterPage } from '../../../components/admin/mail-center-page';
import { emailLink, plainTextFromRich, richTextFromPlain } from '../../../components/admin/mail-center-body-format';
import './mail-center.css';

const RichMailBody = lazy(() => import('../../../components/admin/mail-center-rich-body'));

type BodyFormat = 'text' | 'markdown' | 'html';
type Draft = { id: number; recipients: string[] | null; recipient_groups: { cc: string[]; bcc: string[] } | null; subject: string | null; body: string | null; body_format: BodyFormat };
type SenderIdentity = { id: number; label: string; address: string };
type Template = { id: number; title: string; subject: string; body: string; format: BodyFormat };
type Attachment = { id: number; name: string; size: number; url: string };
type Summary = { id: number; subject: string | null; updatedAt: string; url: string };
type NoticeMailbox = { id: number; address: string };
type Props = {
  noticeMailboxes: NoticeMailbox[];
  googleRecipientVerification?: boolean;
  verifiedReaderHosts?: string[];
  draft: Draft | null;
  attachments: Attachment[];
  attachmentUrl: string | null;
  contactsUrl: string;
  templatesUrl: string;
  saveTemplateUrl: string | null;
  templates: Template[];
  selectedTemplate: Template | null;
  drafts: { data: Summary[]; prev_page_url: string | null; next_page_url: string | null };
  indexUrl: string;
  accountsUrl: string;
  inboxUrl: string;
  outboxUrl: string;
  domainsUrl: string;
  dashboardUrl: string;
  identitiesUrl: string;
  privacyUrl: string | null;
  reviewIdentities: SenderIdentity[];
  confidentialUrl: string | null;
  modulesUrl: string | null;
  confidentialStoreUrl: string | null;
  saveUrl: string;
};
type Translate = (en: string, ar: string) => string;

function MailIcon({ name }: { name: 'mail' | 'document' | 'edit' | 'checkmark-circle' | 'dismiss-circle' | 'document-add' }) {
  return <img className="mail-center__icon" src={`/assets/mail-center/${name}.svg`} width={24} height={24} alt="" />;
}

export default function MailCenterDrafts({ draft, attachments, attachmentUrl, contactsUrl, templatesUrl, saveTemplateUrl, templates, selectedTemplate, drafts, accountsUrl, identitiesUrl, privacyUrl, reviewIdentities, modulesUrl, confidentialUrl, confidentialStoreUrl, noticeMailboxes, googleRecipientVerification, verifiedReaderHosts = [], inboxUrl, outboxUrl, domainsUrl, dashboardUrl, indexUrl, saveUrl }: Props) {
  const arabic = usePage<{ locale: string }>().props.locale === 'ar';
  const t: Translate = (en, ar) => arabic ? ar : en;
  const title = t('NEXVARY Mail Center', 'مركز بريد NEXVARY');
  const dates = new Intl.DateTimeFormat(arabic ? 'ar' : 'en', { dateStyle: 'medium' });

  return (
    <MailCenterPage>
      <Head title={title} />
      <AdminNav active="Mail Center" />
      <div className="mail-center__surface">
        <header className="mail-center__header">
          <h1><MailIcon name="mail" />{title}</h1>
          <nav className="mail-center__actions" aria-label={t('Mail Center settings', 'إعدادات مركز البريد')}>
            <Link className="mail-center__button" href={outboxUrl}>{t('Outbox', 'البريد الصادر')}</Link>
            <Link className="mail-center__button" href={inboxUrl}>{t('Inbox', 'البريد الوارد')}</Link>
            <Link className="mail-center__button" href={accountsUrl}>{t('Mail accounts', 'حسابات البريد')}</Link>
            {modulesUrl && <Link className="mail-center__button" href={modulesUrl}>{t('Modules', 'الوحدات')}</Link>}
            {confidentialUrl && <Link className="mail-center__button" href={confidentialUrl}>{t('Confidential links', 'الروابط السرية')}</Link>}
            <Link className="mail-center__button" href={contactsUrl}>{t('Contacts', 'جهات الاتصال')}</Link>
            <Link className="mail-center__button" href={templatesUrl}>{t('Templates', 'القوالب')}</Link>
            <Link className="mail-center__button" href={dashboardUrl}>{t('Statistics', 'الإحصائيات')}</Link>
            <Link className="mail-center__button" href={domainsUrl}>{t('Domains', 'النطاقات')}</Link>
            <Link className="mail-center__button" href={identitiesUrl}>{t('Sender identities', 'هويات الإرسال')}</Link>
          </nav>
        </header>
        <div className="mail-center__layout">
          <section className="mail-center__panel" aria-labelledby="mail-drafts-title">
            <h2 id="mail-drafts-title"><MailIcon name="document" />{t('Drafts', 'المسودات')}</h2>
            <Link className="mail-center__button" href={indexUrl}><MailIcon name="edit" />{t('New draft', 'مسودة جديدة')}</Link>
            {drafts.data.length ? (
              <ul className="mail-center__drafts">
                {drafts.data.map(item => (
                  <li key={item.id}>
                    <Link href={item.url} aria-current={draft?.id === item.id ? 'page' : undefined}>
                      <span dir="auto">{item.subject || t('(No subject)', '(بلا موضوع)')}</span>
                      <time dateTime={item.updatedAt}>{dates.format(new Date(item.updatedAt))}</time>
                    </Link>
                  </li>
                ))}
              </ul>
            ) : <p>{t('No drafts on this page.', 'لا توجد مسودات في هذه الصفحة.')}</p>}
            {(drafts.prev_page_url || drafts.next_page_url) && (
              <nav className="mail-center__actions" aria-label={t('Draft pages', 'صفحات المسودات')}>
                {drafts.prev_page_url && <Link className="mail-center__button" href={drafts.prev_page_url}>{t('Previous', 'السابق')}</Link>}
                {drafts.next_page_url && <Link className="mail-center__button" href={drafts.next_page_url}>{t('Next', 'التالي')}</Link>}
              </nav>
            )}
          </section>
          <div>
            <DraftEditor key={draft?.id ?? `new-${selectedTemplate?.id ?? 'blank'}`} draft={draft} templates={templates} selectedTemplate={selectedTemplate} saveUrl={saveUrl} privacyUrl={privacyUrl} reviewIdentities={reviewIdentities} t={t} />
            {saveTemplateUrl && <Link className="mail-center__button" href={saveTemplateUrl}>{t('Create template from saved draft', 'أنشئ قالبًا من المسودة المحفوظة')}</Link>}
            {confidentialStoreUrl && <ConfidentialLinkForm url={confidentialStoreUrl} mailboxes={noticeMailboxes} googleVerification={googleRecipientVerification ?? false} readerHosts={verifiedReaderHosts} t={t} />}
            {attachmentUrl && <AttachmentPanel key={attachmentUrl} url={attachmentUrl} files={attachments} t={t} />}
          </div>
        </div>
      </div>
    </MailCenterPage>
  );
}

function DraftEditor({ draft, templates, selectedTemplate, saveUrl, privacyUrl, reviewIdentities, t }: { draft: Draft | null; templates: Template[]; selectedTemplate: Template | null; saveUrl: string; privacyUrl: string | null; reviewIdentities: SenderIdentity[]; t: Translate }) {
  const [reviewIdentity, setReviewIdentity] = useState('');
  const form = useForm({
    mail_recipients: draft?.recipients?.join(', ') ?? '',
    mail_cc: draft?.recipient_groups?.cc.join(', ') ?? '',
    mail_bcc: draft?.recipient_groups?.bcc.join(', ') ?? '',
    mail_subject: draft?.subject ?? selectedTemplate?.subject ?? '',
    mail_body: draft?.body ?? selectedTemplate?.body ?? '',
    mail_body_format: draft?.body_format ?? selectedTemplate?.format ?? 'text' as BodyFormat,
  });
  const message = useRef<HTMLTextAreaElement>(null);
  const [link, setLink] = useState<string | null>(null);
  const [linkInvalid, setLinkInvalid] = useState(false);
  const removal = useForm({});
  const insert = (before: string, after = '', placeholder = '', startBlock = false) => {
    const editor = message.current;
    if (!editor) return;
    const { selectionStart, selectionEnd, value } = editor;
    const selection = value.slice(selectionStart, selectionEnd) || placeholder;
    const blockBreak = startBlock && selectionStart > 0 && !value.slice(0, selectionStart).endsWith('\n\n') ? '\n\n' : '';
    const offset = selectionStart + blockBreak.length + before.length;
    const replacement = value.slice(0, selectionStart) + blockBreak + before + selection + after + value.slice(selectionEnd);
    if (replacement.length > editor.maxLength) return;
    form.setData('mail_body', replacement);
    requestAnimationFrame(() => {
      editor.focus();
      editor.setSelectionRange(offset, offset + selection.length);
    });
  };
  const applyLink = () => {
    const destination = emailLink(link ?? '');
    if (!destination) {
      setLinkInvalid(true);
      return;
    }
    insert('[', '](<' + destination + '>)', t('Link text', 'نص الرابط'));
    setLink(null);
    setLinkInvalid(false);
  };
  const changeFormat = (format: BodyFormat) => {
    const previous = form.data.mail_body_format;
    const hasBody = Boolean(form.data.mail_body);
    if (hasBody && (previous === 'html' || (previous === 'markdown' && format === 'html'))
      && !window.confirm(t('Change formats and keep the message as plain text?', 'هل تريد تغيير التنسيق والاحتفاظ بمحتوى الرسالة كنص عادي؟'))) return;

    const body = previous === 'html' ? plainTextFromRich(form.data.mail_body) : form.data.mail_body;
    form.setData(data => ({
      ...data, mail_body: format === 'html' ? richTextFromPlain(body) : body, mail_body_format: format,
    }));
  };
  const errorList = Object.values(form.errors);
  const save = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    const addresses = (value: string) => value.split(/[,;،؛\n]+/).map(address => address.trim()).filter(Boolean);
    form.transform(data => ({
      ...data,
      mail_recipients: addresses(data.mail_recipients),
      mail_cc: addresses(data.mail_cc),
      mail_bcc: addresses(data.mail_bcc),
    }));
    form.submit(draft ? 'put' : 'post', saveUrl, { preserveScroll: true });
  };

  return (
    <section className="mail-center__panel" aria-labelledby="mail-editor-title">
      <h2 id="mail-editor-title"><MailIcon name="edit" />{draft ? t('Edit draft', 'تعديل المسودة') : t('Compose draft', 'كتابة مسودة')}</h2>
      <form onSubmit={save}>
        {templates.length > 0 && <label>{t('Apply a template', 'استخدم قالبًا')}
          <select value="" onChange={event => {
            const template = templates.find(item => item.id.toString() === event.target.value);
            if (template && (!form.data.mail_subject && !form.data.mail_body || window.confirm(t('Replace the subject and message with the selected template?', 'هل تريد استبدال الموضوع والرسالة بالقالب المحدد؟')))) {
              form.setData(data => ({ ...data, mail_subject: template.subject, mail_body: template.body, mail_body_format: template.format }));
            }
          }}>
            <option value="">{t('Select a template', 'اختر قالبًا')}</option>
            {templates.map(item => <option key={item.id} value={item.id}>{item.title}</option>)}
          </select>
        </label>}
        <label htmlFor="mail-recipients">{t('Recipients', 'المستلمون')}</label>
        <input id="mail-recipients" dir="ltr" maxLength={12750} value={form.data.mail_recipients} aria-describedby="mail-recipient-hint" onChange={event => form.setData('mail_recipients', event.target.value)} />
        <small id="mail-recipient-hint">{t('Separate addresses with commas.', 'افصل بين العناوين بفواصل.')}</small>
        <label htmlFor="mail-cc">{t('CC', 'نسخة')}</label>
        <input id="mail-cc" dir="ltr" maxLength={12750} value={form.data.mail_cc} onChange={event => form.setData('mail_cc', event.target.value)} />
        <label htmlFor="mail-bcc">{t('BCC', 'نسخة مخفية')}</label>
        <input id="mail-bcc" dir="ltr" maxLength={12750} value={form.data.mail_bcc} onChange={event => form.setData('mail_bcc', event.target.value)} />
        <label htmlFor="mail-subject">{t('Subject', 'الموضوع')}</label>
        <input id="mail-subject" dir="auto" maxLength={255} value={form.data.mail_subject} onChange={event => form.setData('mail_subject', event.target.value)} />
        <label htmlFor="mail-body-format">{t('Message format', 'تنسيق الرسالة')}</label>
        <select id="mail-body-format" value={form.data.mail_body_format} onChange={event => changeFormat(event.target.value as BodyFormat)}>
          <option value="text">{t('Plain text', 'نص عادي')}</option>
          <option value="markdown">{t('Formatted email', 'بريد منسّق')}</option>
          <option value="html">{t('Rich text', 'نص غني')}</option>
        </select>
        {form.data.mail_body_format === 'markdown' && <>
          <div className="mail-center__actions mail-center__format" role="group" aria-label={t('Message formatting', 'أدوات تنسيق الرسالة')}>
            <button className="mail-center__button" type="button" onClick={() => insert('**', '**', t('Bold text', 'نص عريض'))}><strong>{t('Bold', 'عريض')}</strong></button>
            <button className="mail-center__button" type="button" onClick={() => insert('*', '*', t('Italic text', 'نص مائل'))}><em>{t('Italic', 'مائل')}</em></button>
            <button className="mail-center__button" type="button" onClick={() => insert('## ', '\n\n', t('Heading', 'عنوان'), true)}>{t('Heading', 'عنوان')}</button>
            <button className="mail-center__button" type="button" onClick={() => insert('- ', '\n', t('List item', 'عنصر قائمة'), true)}>{t('List', 'قائمة')}</button>
            <button className="mail-center__button" type="button" onClick={() => insert('> ', '\n\n', t('Quoted text', 'النص المقتبس'), true)}>{t('Quote', 'اقتباس')}</button>
            <button className="mail-center__button" type="button" aria-expanded={link !== null} onClick={() => { setLink(link === null ? '' : null); setLinkInvalid(false); }}>{t('Link', 'رابط')}</button>
          </div>
          {link !== null && <div>
            <label htmlFor="mail-format-link">{t('Link URL', 'عنوان الرابط')}</label>
            <input id="mail-format-link" dir="ltr" type="text" inputMode="url" value={link} aria-invalid={linkInvalid} onChange={event => { setLink(event.target.value); setLinkInvalid(false); }} />
            <button type="button" className="mail-center__button" onClick={applyLink}>{t('Insert link', 'إدراج الرابط')}</button>
            {linkInvalid && <p role="alert" className="mail-center__errors">{t('Enter a valid HTTPS or HTTP address.', 'أدخل عنوان HTTPS أو HTTP صالحًا.')}</p>}
          </div>}
          <small id="mail-format-hint">{t('Use the formatting buttons or Markdown. Save to review the formatted email in Privacy preview.', 'استخدم أزرار التنسيق أو Markdown. احفظ المسودة لمراجعة البريد المنسّق في معاينة الخصوصية.')}</small>
        </>}
        {form.data.mail_body_format === 'html' ? <>
          <span id="mail-body-label">{t('Message', 'الرسالة')}</span>
          <Suspense fallback={<p role="status">{t('Loading editor…', 'جارٍ تحميل المحرر…')}</p>}>
            <RichMailBody value={form.data.mail_body} onChange={value => form.setData('mail_body', value)} t={t} />
          </Suspense>
        </> : <>
          <label htmlFor="mail-body">{t('Message', 'الرسالة')}</label>
          <textarea ref={message} id="mail-body" aria-describedby={form.data.mail_body_format === 'markdown' ? 'mail-format-hint' : undefined} dir="auto" rows={12} maxLength={50000} value={form.data.mail_body} onChange={event => form.setData('mail_body', event.target.value)} />
        </>}
        {errorList.length > 0 && <ul className="mail-center__errors" role="alert">{errorList.map((error, index) => <li key={index}>{error}</li>)}</ul>}
        {form.recentlySuccessful && <p role="status">{t('Draft saved.', 'حُفظت المسودة.')}</p>}
        {reviewIdentities.length > 0 && <label>{t('Sender identity for review', 'هوية المرسل للمراجعة')}
          <select value={reviewIdentity} onChange={event => setReviewIdentity(event.target.value)}>
            <option value="">{t('Use the draft’s default sender', 'استخدم المرسل الافتراضي للمسودة')}</option>
            {reviewIdentities.map(identity => <option key={identity.id} value={identity.id}>{identity.label} · {identity.address}</option>)}
          </select>
        </label>}
        <div className="mail-center__actions">
          <button className="mail-center__button mail-center__button--primary" type="submit" disabled={form.processing || removal.processing}>
            <MailIcon name="checkmark-circle" />{form.processing ? t('Saving…', 'جارٍ الحفظ…') : t('Save draft', 'حفظ المسودة')}
          </button>
          {privacyUrl && <Link className="mail-center__button" href={reviewIdentity ? `${privacyUrl}?identity=${reviewIdentity}` : privacyUrl}>{t('Privacy preview', 'معاينة الخصوصية')}</Link>}
          {draft && (
            <button className="mail-center__button mail-center__button--danger" type="button" disabled={form.processing || removal.processing} onClick={() => {
              if (window.confirm(t('Delete this draft?', 'هل تريد حذف هذه المسودة؟'))) removal.delete(saveUrl);
            }}>
              <MailIcon name="dismiss-circle" />{t('Delete draft', 'حذف المسودة')}
            </button>
          )}
        </div>
      </form>
    </section>
  );
}


function AttachmentPanel({ url, files, t }: { url: string; files: Attachment[]; t: Translate }) {
  const form = useForm<{ file: File | null }>({ file: null });
  const removal = useForm({});
  const upload = (file: File) => {
    form.transform(() => ({ file }));
    form.post(url, { forceFormData: true, preserveScroll: true, onFinish: () => form.reset() });
  };

  return (
    <section className="mail-center__panel mail-center__attachments">
      <h2><MailIcon name="document-add" />{t('Attachments', 'المرفقات')}</h2>
      <label className="mail-center__drop-target" onDragOver={event => event.preventDefault()} onDrop={event => {
        event.preventDefault();
        const dropped = event.dataTransfer.files[0];
        if (dropped && !form.processing) upload(dropped);
      }}>
        {t('Choose or drop one file', 'اختر ملفًا أو أفلته هنا')}
        <input type="file" disabled={form.processing} accept=".pdf,.png,.jpg,.jpeg,.txt,.csv,.docx,.xlsx,.pptx" onChange={event => {
          const selected = event.target.files?.[0];
          if (selected) upload(selected);
          event.target.value = '';
        }} />
      </label>
      <small>{t('Up to 10 files, 2 MiB total.', 'حتى 10 ملفات، بمجموع 2 ميبيبايت.')}</small>
      {form.processing && <p role="status">{t('Uploading attachment…', 'جارٍ رفع المرفق…')}</p>}
      {form.errors.file && <p role="alert" className="mail-center__errors">{form.errors.file}</p>}
      <ul className="mail-center__drafts">
        {files.map(file => <li key={file.id} className="mail-center__actions">
          <a className="mail-center__button" href={file.url} download><bdi>{file.name}</bdi> <small>({Math.ceil(file.size / 1024)} KiB)</small></a>
          <button type="button" className="mail-center__button mail-center__button--danger" disabled={removal.processing} onClick={() => removal.delete(file.url, { preserveScroll: true })}>
            {t('Remove', 'إزالة')} <span className="sr-only">{file.name}</span>
          </button>
        </li>)}
      </ul>
    </section>
  );
}

function ConfidentialLinkForm({ url, mailboxes, googleVerification, readerHosts, t }: { url: string; mailboxes: NoticeMailbox[]; googleVerification: boolean; readerHosts: string[]; t: Translate }) {
  const units = { minutes: 1, hours: 60, days: 1440 };
  const [unit, setUnit] = useState<keyof typeof units>('hours');
  const requestId = useRef<string | null>(null);
  const form = useForm({
    duration: '1', start_on_open: false, one_time: true, confidential_password: '',
    reader_label: '', reader_color: '', reader_host: '', send_notice: false, verify_google_recipient: false, notice_recipient: '', notice_mailbox: '', notice_at: '', notice_confirmed: false,
  });
  return <details className="mail-center__panel">
    <summary>{t('Create a confidential reader link', 'أنشئ رابط قراءة سريًا')}</summary>
    <p>{t('The link opens a copy of the saved draft and its attachments. Share the password separately if you set one.', 'يفتح الرابط نسخة من المسودة المحفوظة ومرفقاتها. إذا عيّنت كلمة مرور فأرسلها عبر قناة منفصلة.')}</p>
    <form onSubmit={event => {
      event.preventDefault();
      if (form.data.send_notice && !requestId.current) requestId.current = window.crypto.randomUUID();
      form.transform(({ duration, notice_at, ...settings }) => ({
        ...settings,
        verify_google_recipient: settings.send_notice && settings.verify_google_recipient,
        minutes: Number(duration) * units[unit],
        notice_request: requestId.current,
        notice_at: notice_at ? new Date(notice_at).toISOString().replace(/\.\d{3}Z$/, '+00:00') : null,
      }));
      form.post(url, { onFinish: () => form.reset('confidential_password') });
    }}>
      <label>{t('Access duration', 'مدة الوصول')}
        <input type="number" min={1} max={43200 / units[unit]} required value={form.data.duration} onChange={event => form.setData('duration', event.target.value)} />
      </label>
      <label>{t('Duration unit', 'وحدة المدة')}
        <select value={unit} onChange={event => setUnit(event.target.value as keyof typeof units)}>
          <option value="minutes">{t('Minutes', 'دقائق')}</option>
          <option value="hours">{t('Hours', 'ساعات')}</option>
          <option value="days">{t('Days', 'أيام')}</option>
        </select>
      </label>
      <label>{t('Optional reader password', 'كلمة مرور اختيارية للقارئ')}
        <input type="password" autoComplete="new-password" minLength={8} maxLength={72} value={form.data.confidential_password}
          onChange={event => form.setData('confidential_password', event.target.value)} />
      </label>
      <label><input type="checkbox" className="mail-center__checkbox" checked={form.data.start_on_open} onChange={event => form.setData('start_on_open', event.target.checked)} />
        {t('Start the duration on first open, up to 30 days from creation', 'ابدأ المدة عند أول فتح وبحد أقصى 30 يومًا من الإنشاء')}
      </label>
      <label><input type="checkbox" className="mail-center__checkbox" checked={form.data.one_time} onChange={event => form.setData('one_time', event.target.checked)} />
        {t('Allow only one opening', 'اسمح بفتح الرابط مرة واحدة فقط')}
      </label>
      <label>{t('Optional reader heading', 'عنوان اختياري لصفحة القراءة')}
        <input maxLength={60} value={form.data.reader_label} onChange={event => form.setData('reader_label', event.target.value)} />
      </label>
      <label>{t('Optional reader accent color', 'لون اختياري لصفحة القراءة')}
        <input type="color" value={form.data.reader_color || '#245a81'} onChange={event => form.setData('reader_color', event.target.value)} />
      </label>
      {readerHosts.length > 0 && <label>{t('Reader domain', 'نطاق القراءة')}
        <select value={form.data.reader_host} onChange={event => {
          const host = event.target.value;
          form.setData(data => ({ ...data, reader_host: host, verify_google_recipient: host ? false : data.verify_google_recipient }));
        }}>
          <option value="">{t('Primary domain', 'النطاق الأساسي')}</option>
          {readerHosts.map(host => <option key={host} value={host}>{host}</option>)}
        </select>
      </label>}
      {mailboxes.length > 0 && <label><input type="checkbox" className="mail-center__checkbox" checked={form.data.send_notice}
        onChange={event => form.setData('send_notice', event.target.checked)} />
        {t('Email a link to one recipient', 'أرسل رابطًا إلى مستلم واحد بالبريد')}
      </label>}
      {form.data.send_notice && <>
        <label>{t('Send notice from', 'أرسل الإشعار من')}
          <select required value={form.data.notice_mailbox} onChange={event => form.setData('notice_mailbox', event.target.value)}>
            <option value="">{t('Select a mailbox', 'اختر صندوقًا')}</option>
            {mailboxes.map(mailbox => <option key={mailbox.id} value={mailbox.id}>{mailbox.address}</option>)}
          </select>
        </label>
        <label>{t('Recipient email', 'بريد المستلم')}
          <input required type="email" dir="ltr" maxLength={254} value={form.data.notice_recipient} onChange={event => form.setData('notice_recipient', event.target.value)} />
        </label>
        <label>{t('Schedule the notice in your local time', 'جدوِل الإشعار بتوقيتك المحلي')}
          <input type="datetime-local" value={form.data.notice_at} onChange={event => form.setData('notice_at', event.target.value)} />
        </label>
        {googleVerification && !form.data.reader_host && <label>
          <input type="checkbox" className="mail-center__checkbox" checked={form.data.verify_google_recipient} onChange={event => form.setData('verify_google_recipient', event.target.checked)} />
          {t('Verify the recipient with Google', 'تحقّق من حساب المستلم عبر Google')}
        </label>}
        <p>{form.data.verify_google_recipient
          ? t('The recipient must sign in to the matching Gmail or Google Workspace account before opening.', 'يجب على المستلم الدخول إلى حساب Gmail أو Google Workspace المطابق قبل فتح الرسالة.')
          : t('The recipient can open the link once using the emailed address and an eight-digit code. Share the code separately.', 'يمكن للمستلم فتح الرابط مرة واحدة باستخدام عنوانه ورمز من ثمانية أرقام. شارك الرمز عبر قناة منفصلة.')}</p>
        <label><input required type="checkbox" className="mail-center__checkbox" checked={form.data.notice_confirmed}
          onChange={event => form.setData('notice_confirmed', event.target.checked)} />
          {t('Authorize sending this link-only notice to the address above', 'أوافق على إرسال إشعار الرابط فقط إلى العنوان أعلاه')}
        </label>
      </>}
      {Object.values(form.errors).length > 0 && <ul className="mail-center__errors" role="alert">
        {Object.values(form.errors).map(error => <li key={error}>{error}</li>)}
      </ul>}
      <button type="submit" className="mail-center__button" disabled={form.processing}>{form.data.send_notice ? t('Queue notice', 'أضف الإشعار إلى الطابور') : t('Create link', 'أنشئ الرابط')}</button>
    </form>
  </details>;
}
