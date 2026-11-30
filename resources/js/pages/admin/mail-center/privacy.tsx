import { Head, Link, router, usePage } from '@inertiajs/react';
import { AdminNav } from '../../../components/admin/admin-nav';
import './mail-center.css';

type Preview = {
  from: string;
  displayName: string | null;
  replyTo: string | null;
  recipients: string[];
  subject: string | null;
  signature: string | null;
  links: string[];
  flags: { platformReference: boolean; credentials: boolean };
};
type Props = {
  selected: number | null;
  identities: { id: number; label: string }[];
  preview: Preview | null;
  previewUrl: string;
  draftUrl: string;
  identitiesUrl: string;
};

export default function MailCenterPrivacy({ selected, identities, preview, previewUrl, draftUrl, identitiesUrl }: Props) {
  const arabic = usePage<{ locale: string }>().props.locale === 'ar';
  const t = (en: string, ar: string) => arabic ? ar : en;
  const title = t('Privacy preview', 'معاينة الخصوصية');

  return (
    <main className="mail-center" data-theme="system" dir={arabic ? 'rtl' : 'ltr'}>
      <Head title={title} />
      <AdminNav active="Mail Center" />
      <div className="mail-center__surface">
        <header className="mail-center__header">
          <h1>{title}</h1>
          <Link className="mail-center__button" href={draftUrl}>{t('Edit draft', 'تعديل المسودة')}</Link>
        </header>
        <section className="mail-center__panel">
          {preview ? (
            <>
              <label>
                {t('Sender identity', 'هوية المرسل')}
                <select value={selected ?? ''} onChange={event => router.get(previewUrl, { identity: event.target.value }, { preserveScroll: true })}>
                  {identities.map(identity => <option key={identity.id} value={identity.id}>{identity.label}</option>)}
                </select>
              </label>
              <dl className="mail-center__preview">
                <dt>{t('From', 'من')}</dt><dd><bdi>{preview.displayName ? preview.displayName + ' · ' : ''}{preview.from}</bdi></dd>
                <dt>{t('Reply-To', 'عنوان الرد')}</dt><dd><bdi>{preview.replyTo ?? preview.from}</bdi></dd>
                <dt>{t('To', 'إلى')}</dt><dd><bdi>{preview.recipients.join(', ') || '—'}</bdi></dd>
                <dt>{t('Subject', 'الموضوع')}</dt><dd><bdi>{preview.subject ?? '—'}</bdi></dd>
                <dt>{t('Signature', 'التوقيع')}</dt><dd className="whitespace-pre-wrap" dir="auto">{preview.signature ?? '—'}</dd>
                <dt>{t('Links in the draft and signature', 'روابط المسودة والتوقيع')}</dt>
                <dd>{preview.links.length ? <ul>{preview.links.map(link => <li key={link}><bdi>{link}</bdi></li>)}</ul> : '—'}</dd>
              </dl>
              {preview.flags.platformReference && <p role="status">{t('Review references to NEXVARY in the selected sender or draft.', 'راجع الإشارات إلى NEXVARY في الهوية أو المسودة.')}</p>}
              {preview.flags.credentials && <p role="status">{t('The draft or signature may contain a credential. Review it before sending.', 'قد تتضمن المسودة أو التوقيع بيانات اعتماد. راجعها قبل الإرسال.')}</p>}
              <p>{t('This preview covers the draft and chosen identity. The mail provider adds transport and authentication headers.', 'تغطي هذه المعاينة المسودة والهوية المختارة. يضيف مزود البريد ترويسات النقل والمصادقة.')}</p>
            </>
          ) : <Link className="mail-center__button" href={identitiesUrl}>{t('Set up an active sender identity', 'أعدّ هوية إرسال نشطة')}</Link>}
        </section>
      </div>
    </main>
  );
}
