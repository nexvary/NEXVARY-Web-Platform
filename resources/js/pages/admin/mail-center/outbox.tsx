import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { AdminNav } from '../../../components/admin/admin-nav';
import { MailCenterPage } from '../../../components/admin/mail-center-page';
import './mail-center.css';

type Delivery = { id: number; subject: string; from: string; state: string; dispatchAt: string; cancelUrl: string | null };
type Props = { deliveries: { data: Delivery[]; prev_page_url: string | null; next_page_url: string | null }; draftsUrl: string };

export default function MailCenterOutbox({ deliveries, draftsUrl }: Props) {
  const arabic = usePage<{ locale: string }>().props.locale === 'ar';
  const t = (en: string, ar: string) => arabic ? ar : en;
  const cancellation = useForm({});
  const title = t('Outbox', 'البريد الصادر');
  const dates = new Intl.DateTimeFormat(arabic ? 'ar' : 'en', { dateStyle: 'medium', timeStyle: 'short' });
  const labels: Record<string, string> = {
    queued: t('Queued', 'في قائمة الانتظار'),
    sending: t('Sending', 'جارٍ الإرسال'),
    accepted: t('Accepted by the provider', 'قبله مزود البريد'),
    deferred: t('Delivery uncertain — review before resending', 'تعذر تأكيد الإرسال. راجع الحالة قبل إعادة الإرسال'),
    failed: t('Failed', 'فشل الإرسال'),
    cancelled: t('Cancelled', 'أُلغي'),
  };

  return (
    <MailCenterPage>
      <Head title={title} />
      <AdminNav active="Mail Center" />
      <div className="mail-center__surface">
        <header className="mail-center__header">
          <h1><img src="/assets/mail-center/calendar.svg" width={24} height={24} alt="" />{title}</h1>
          <Link className="mail-center__button" href={draftsUrl}>{t('Drafts', 'المسودات')}</Link>
        </header>
        <section className="mail-center__panel">
          {deliveries.data.length > 0 ? <ul className="mail-center__drafts">
            {deliveries.data.map(item => {
              const cancelUrl = item.cancelUrl;
              return <li className="mail-center__panel" key={item.id}>
                <h2 dir="auto">{item.subject}</h2>
                <p><bdi>{item.from}</bdi> · <time dateTime={item.dispatchAt}>{dates.format(new Date(item.dispatchAt))}</time></p>
                <p>{labels[item.state] ?? item.state}</p>
                {cancelUrl && <button type="button" disabled={cancellation.processing} className="mail-center__button" onClick={() => {
                  if (window.confirm(t('Cancel this queued message?', 'هل تريد إلغاء هذه الرسالة؟'))) cancellation.delete(cancelUrl);
                }}>{t('Cancel delivery', 'إلغاء الإرسال')}</button>}
              </li>;
            })}
          </ul> : <p>{t('No messages in the outbox.', 'لا توجد رسائل في البريد الصادر.')}</p>}
          {(deliveries.prev_page_url || deliveries.next_page_url) && <nav className="mail-center__actions" aria-label={t('Outbox pages', 'صفحات البريد الصادر')}>
            {deliveries.prev_page_url && <Link className="mail-center__button" href={deliveries.prev_page_url}>{t('Previous', 'السابق')}</Link>}
            {deliveries.next_page_url && <Link className="mail-center__button" href={deliveries.next_page_url}>{t('Next', 'التالي')}</Link>}
          </nav>}
        </section>
      </div>
    </MailCenterPage>
  );
}
