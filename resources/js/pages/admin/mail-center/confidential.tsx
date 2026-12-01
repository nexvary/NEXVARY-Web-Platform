import { Head, Link, router, usePage } from '@inertiajs/react';
import { AdminNav } from '../../../components/admin/admin-nav';
import { MailCenterPage } from '../../../components/admin/mail-center-page';
import './mail-center.css';

const statuses = {
  unopened: ['Unopened', 'لم تُفتح'],
  opened: ['Opened', 'مفتوحة'],
  exhausted: ['Open limit reached', 'بلغت حد الفتح'],
  expired: ['Expired', 'منتهية'],
  revoked: ['Revoked', 'ملغاة'],
} as const;

type AccessRecord = {
  id: number;
  status: keyof typeof statuses;
  opens: number;
  expires: number;
  revokeUrl: string;
};
type Props = {
  records: { data: AccessRecord[]; prev_page_url: string | null; next_page_url: string | null };
  composerUrl: string;
  issued: string | null;
  readerCode: string | null;
};

export default function Confidential({ records, composerUrl, issued, readerCode }: Props) {
  const arabic = usePage<{ locale: string }>().props.locale === 'ar';
  const t = (en: string, ar: string) => arabic ? ar : en;
  const date = new Intl.DateTimeFormat(arabic ? 'ar' : 'en', { dateStyle: 'medium', timeStyle: 'short' });
  const title = t('Confidential links', 'الروابط السرية');

  return <MailCenterPage>
    <Head title={title} />
    <AdminNav active="Mail Center" />
    <div className="mail-center__surface">
      <header className="mail-center__header">
        <h1>{title}</h1>
        <Link className="mail-center__button" href={composerUrl}>{t('Drafts', 'المسودات')}</Link>
      </header>
      <section className="mail-center__panel">
        {readerCode && <label>{t('Notice queued. Copy the one-time code and share it separately with the recipient.', 'أُضيف الإشعار إلى الطابور. انسخ رمز الاستخدام الواحد وشاركه مع المستلم عبر قناة منفصلة.')}
          <input readOnly value={readerCode} dir="ltr" onFocus={event => event.target.select()} />
        </label>}
        {issued && <label>{t('Copy this link now and share it with the intended reader.', 'انسخ الرابط الآن وشاركه مع القارئ المقصود.')}
          <input readOnly value={issued} dir="ltr" onFocus={event => event.target.select()} />
        </label>}
        {records.data.length === 0 && <p>{t('Create a confidential link from a saved draft.', 'أنشئ رابطًا سريًا من مسودة محفوظة.')}</p>}
        {records.data.map(record => <dl key={record.id}>
          <dt>{t('Link', 'الرابط')}</dt><dd>{record.id}</dd>
          <dt>{t('Status', 'الحالة')}</dt><dd>{statuses[record.status][arabic ? 1 : 0]}</dd>
          <dt>{t('Access deadline', 'آخر موعد للوصول')}</dt><dd>{date.format(record.expires * 1000)}</dd>
          <dt>{t('Opens', 'مرات الفتح')}</dt><dd>{record.opens}</dd>
          {(record.status === 'unopened' || record.status === 'opened') && <dd>
            <button type="button" className="mail-center__button" onClick={() => {
              if (window.confirm(t('Revoke access to this message?', 'هل تريد إلغاء الوصول إلى هذه الرسالة؟'))) {
                router.delete(record.revokeUrl, { preserveScroll: true });
              }
            }}>{t('Revoke access', 'إلغاء الوصول')}</button>
          </dd>}
        </dl>)}
        <nav className="mail-center__actions" aria-label={t('Pages', 'الصفحات')}>
          {records.prev_page_url && <Link href={records.prev_page_url}>{t('Previous', 'السابق')}</Link>}
          {records.next_page_url && <Link href={records.next_page_url}>{t('Next', 'التالي')}</Link>}
        </nav>
      </section>
    </div>
  </MailCenterPage>;
}
