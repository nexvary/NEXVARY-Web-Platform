import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';
import { AdminNav } from '../../../components/admin/admin-nav';
import './mail-center.css';

type Draft = { id: number; recipients: string[] | null; recipient_groups: { cc: string[]; bcc: string[] } | null; subject: string | null; body: string | null };
type Template = { id: number; title: string; subject: string; body: string };
type Attachment = { id: number; name: string; size: number; url: string };
type Summary = { id: number; subject: string | null; updatedAt: string; url: string };
type Props = {
  draft: Draft | null;
  attachments: Attachment[];
  attachmentUrl: string | null;
  contactsUrl: string;
  templatesUrl: string;
  templates: Template[];
  drafts: { data: Summary[]; prev_page_url: string | null; next_page_url: string | null };
  indexUrl: string;
  accountsUrl: string;
  inboxUrl: string;
  outboxUrl: string;
  domainsUrl: string;
  dashboardUrl: string;
  identitiesUrl: string;
  privacyUrl: string | null;
  saveUrl: string;
};
type Translate = (en: string, ar: string) => string;

function MailIcon({ name }: { name: 'mail' | 'document' | 'edit' | 'checkmark-circle' | 'dismiss-circle' }) {
  return <img className="mail-center__icon" src={`/assets/mail-center/${name}.svg`} width={24} height={24} alt="" />;
}

export default function MailCenterDrafts({ draft, attachments, attachmentUrl, contactsUrl, templatesUrl, templates, drafts, accountsUrl, identitiesUrl, privacyUrl, inboxUrl, outboxUrl, domainsUrl, dashboardUrl, indexUrl, saveUrl }: Props) {
  const arabic = usePage<{ locale: string }>().props.locale === 'ar';
  const t: Translate = (en, ar) => arabic ? ar : en;
  const title = t('NEXVARY Mail Center', 'مركز بريد NEXVARY');
  const dates = new Intl.DateTimeFormat(arabic ? 'ar' : 'en', { dateStyle: 'medium' });
  const [theme, setTheme] = useState<'system' | 'light' | 'dark'>('system');

  return (
    <main className="mail-center" data-theme={theme} dir={arabic ? 'rtl' : 'ltr'}>
      <Head title={title} />
      <AdminNav active="Mail Center" />
      <div className="mail-center__surface">
        <header className="mail-center__header">
          <h1><MailIcon name="mail" />{title}</h1>
          <nav className="mail-center__actions" aria-label={t('Mail Center settings', 'إعدادات مركز البريد')}>
            <Link className="mail-center__button" href={outboxUrl}>{t('Outbox', 'البريد الصادر')}</Link>
            <Link className="mail-center__button" href={inboxUrl}>{t('Inbox', 'البريد الوارد')}</Link>
            <Link className="mail-center__button" href={accountsUrl}>{t('Mail accounts', 'حسابات البريد')}</Link>
            <Link className="mail-center__button" href={contactsUrl}>{t('Contacts', 'جهات الاتصال')}</Link>
            <Link className="mail-center__button" href={templatesUrl}>{t('Templates', 'القوالب')}</Link>
            <Link className="mail-center__button" href={dashboardUrl}>{t('Statistics', 'الإحصائيات')}</Link>
            <Link className="mail-center__button" href={domainsUrl}>{t('Domains', 'النطاقات')}</Link>
            <Link className="mail-center__button" href={identitiesUrl}>{t('Sender identities', 'هويات الإرسال')}</Link>
          </nav>
          <label>
            {t('Appearance', 'المظهر')}
            <select value={theme} onChange={event => {
              const value = event.target.value;
              if (value === 'light' || value === 'dark' || value === 'system') setTheme(value);
            }}>
              <option value="system">{t('System', 'النظام')}</option>
              <option value="light">{t('Light', 'فاتح')}</option>
              <option value="dark">{t('Dark', 'داكن')}</option>
            </select>
          </label>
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
            <DraftEditor key={draft?.id ?? 'new'} draft={draft} templates={templates} saveUrl={saveUrl} privacyUrl={privacyUrl} t={t} />
            {attachmentUrl && <AttachmentPanel key={attachmentUrl} url={attachmentUrl} files={attachments} t={t} />}
          </div>
        </div>
      </div>
    </main>
  );
}

function DraftEditor({ draft, templates, saveUrl, privacyUrl, t }: { draft: Draft | null; templates: Template[]; saveUrl: string; privacyUrl: string | null; t: Translate }) {
  const form = useForm({
    mail_recipients: draft?.recipients?.join(', ') ?? '',
    mail_cc: draft?.recipient_groups?.cc.join(', ') ?? '',
    mail_bcc: draft?.recipient_groups?.bcc.join(', ') ?? '',
    mail_subject: draft?.subject ?? '',
    mail_body: draft?.body ?? '',
  });
  const removal = useForm({});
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
              form.setData(data => ({ ...data, mail_subject: template.subject, mail_body: template.body }));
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
        <label htmlFor="mail-body">{t('Message', 'الرسالة')}</label>
        <textarea id="mail-body" dir="auto" rows={12} maxLength={50000} value={form.data.mail_body} onChange={event => form.setData('mail_body', event.target.value)} />
        {errorList.length > 0 && <ul className="mail-center__errors" role="alert">{errorList.map((error, index) => <li key={index}>{error}</li>)}</ul>}
        {form.recentlySuccessful && <p role="status">{t('Draft saved.', 'حُفظت المسودة.')}</p>}
        <div className="mail-center__actions">
          <button className="mail-center__button mail-center__button--primary" type="submit" disabled={form.processing || removal.processing}>
            <MailIcon name="checkmark-circle" />{form.processing ? t('Saving…', 'جارٍ الحفظ…') : t('Save draft', 'حفظ المسودة')}
          </button>
          {privacyUrl && <Link className="mail-center__button" href={privacyUrl}>{t('Privacy preview', 'معاينة الخصوصية')}</Link>}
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
      <h2>{t('Attachments', 'المرفقات')}</h2>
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
