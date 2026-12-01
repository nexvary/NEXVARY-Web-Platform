import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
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
  deleteUrl: string | null;
};
type ReaderDomain = { id: number; host: string; record: string; value: string; verified: boolean; verifyUrl: string; removeUrl: string };
type Props = {
  readerDomains: ReaderDomain[];
  domainOptions: string[];
  registerDomainUrl: string;
  records: { data: AccessRecord[]; prev_page_url: string | null; next_page_url: string | null };
  composerUrl: string;
  issued: string | null;
  readerCode: string | null;
  retentionDays: number;
  retentionOptions: number[];
  retentionUrl: string;
};

export default function Confidential({ records, composerUrl, issued, readerCode, retentionDays, retentionOptions, retentionUrl, readerDomains = [], domainOptions = [], registerDomainUrl }: Props) {
  const arabic = usePage<{ locale: string }>().props.locale === 'ar';
  const t = (en: string, ar: string) => arabic ? ar : en;
  const date = new Intl.DateTimeFormat(arabic ? 'ar' : 'en', { dateStyle: 'medium', timeStyle: 'short' });
  const retention = useForm({ days: retentionDays });
  const domain = useForm({ host: '' });
  const domainError = usePage<{ errors: { host?: string } }>().props.errors.host;
  const availableHosts = domainOptions.filter(host => !readerDomains.some(entry => entry.host === host));
  const title = t('Confidential links', 'الروابط السرية');

  return <MailCenterPage>
    <Head title={title} />
    <AdminNav active="Mail Center" />
    <div className="mail-center__surface">
      <header className="mail-center__header">
        <h1>{title}</h1>
        <Link className="mail-center__button" href={composerUrl}>{t('Drafts', 'المسودات')}</Link>
      </header>
      {domainOptions.length > 0 && <section className="mail-center__panel">
        <h2>{t('Reader domains', 'نطاقات القراءة')}</h2>
        {availableHosts.length > 0 && <form onSubmit={event => {
          event.preventDefault();
          domain.post(registerDomainUrl, { preserveScroll: true, onSuccess: () => domain.reset() });
        }}>
          <label>{t('Provisioned HTTPS domain', 'نطاق HTTPS المجهّز')}
            <select value={domain.data.host} onChange={event => domain.setData('host', event.target.value)} required>
              <option value="">{t('Select a domain', 'اختر نطاقًا')}</option>
              {availableHosts.map(host => <option value={host} key={host}>{host}</option>)}
            </select>
          </label>
          <button type="submit" className="mail-center__button" disabled={!domain.data.host || domain.processing}>{t('Start verification', 'ابدأ التحقق')}</button>
        </form>}
        {domainError && <p role="alert">{domainError}</p>}
        {readerDomains.map(entry => <div className="mail-center__panel" key={entry.id}>
          <h3><bdi>{entry.host}</bdi></h3>
          <p>{entry.verified ? t('Verified for up to 30 days', 'تم التحقق لمدة تصل إلى 30 يومًا')
            : t('Add the following TXT record through your DNS administrator.', 'أضف سجل TXT التالي عبر مسؤول DNS.')}</p>
          <dl><dt>{t('Name', 'الاسم')}</dt><dd><bdi>{entry.record}</bdi></dd>
            <dt>{t('Value', 'القيمة')}</dt><dd><bdi>{entry.value}</bdi></dd></dl>
          <div className="mail-center__actions">
            <button type="button" className="mail-center__button" onClick={() => router.post(entry.verifyUrl, {}, { preserveScroll: true })}>{t('Verify TXT record', 'تحقّق من سجل TXT')}</button>
            <button type="button" className="mail-center__button mail-center__button--danger" onClick={() => {
              if (window.confirm(t('Remove this domain and disable its existing reader links?', 'هل تريد إزالة النطاق وتعطيل روابط القراءة المرتبطة به؟'))) {
                router.delete(entry.removeUrl, { preserveScroll: true });
              }
            }}>{t('Remove domain', 'أزل النطاق')}</button>
          </div>
        </div>)}
      </section>}
      <section className="mail-center__panel">
        <form onSubmit={event => { event.preventDefault(); retention.put(retentionUrl, { preserveScroll: true }); }}>
          <label>{t('Delete expired or revoked messages after', 'احذف الرسائل المنتهية أو الملغاة بعد')}
            <select value={retention.data.days} onChange={event => retention.setData('days', Number(event.target.value))}>
              {retentionOptions.map(days => <option key={days} value={days}>
                {days ? t(`${days} days`, `${days} يومًا`) : t('Manual deletion only', 'الحذف اليدوي فقط')}
              </option>)}
            </select>
          </label>
          <button className="mail-center__button" disabled={retention.processing || !retention.isDirty}>{t('Save retention policy', 'احفظ سياسة الاحتفاظ')}</button>
        </form>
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
          {(record.status === 'unopened' || record.status === 'opened' || record.status === 'exhausted') && <dd>
            <button type="button" className="mail-center__button" onClick={() => {
              if (window.confirm(t('Revoke access to this message?', 'هل تريد إلغاء الوصول إلى هذه الرسالة؟'))) {
                router.delete(record.revokeUrl, { preserveScroll: true });
              }
            }}>{t('Revoke access', 'إلغاء الوصول')}</button>
          </dd>}
          {record.deleteUrl && <dd>
            <button type="button" className="mail-center__button mail-center__button--danger" onClick={() => {
              if (record.deleteUrl && window.confirm(t('Permanently delete this message from active storage?', 'هل تريد حذف هذه الرسالة نهائيًا من التخزين النشط؟'))) {
                router.delete(record.deleteUrl, { preserveScroll: true });
              }
            }}>{t('Delete message', 'احذف الرسالة')}</button>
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
