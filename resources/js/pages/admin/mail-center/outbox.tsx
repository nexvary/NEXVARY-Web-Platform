import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { AdminNav } from '../../../components/admin/admin-nav';
import { MailCenterPage } from '../../../components/admin/mail-center-page';
import './mail-center.css';

type Delivery = { id: number; subject: string; from: string; state: string; activityAt: string; cancelUrl: string | null; reviewUrl: string | null };
type View = 'outbox' | 'sent' | 'scheduled';
type Props = { deliveries: { data: Delivery[]; prev_page_url: string | null; next_page_url: string | null }; draftsUrl: string; view: View; views: Record<View, string> };

export default function MailCenterOutbox({ deliveries, draftsUrl, view, views }: Props) {
  const arabic = usePage<{ locale: string }>().props.locale === 'ar';
  const t = (en: string, ar: string) => arabic ? ar : en;
  const cancellation = useForm({});
  const folders: { id: View; label: string }[] = [
    { id: 'outbox', label: t('Outbox', 'البريد الصادر') },
    { id: 'sent', label: t('Sent', 'البريد المرسل') },
    { id: 'scheduled', label: t('Scheduled', 'البريد المجدول') },
  ];
  const title = folders.find(folder => folder.id === view)?.label;
  const empty = {
    outbox: t('No messages in the outbox.', 'لا توجد رسائل في البريد الصادر.'),
    sent: t('No messages have been accepted by a provider.', 'لم يقبل مزود البريد أي رسائل بعد.'),
    scheduled: t('No messages are scheduled.', 'لا توجد رسائل مجدولة.'),
  };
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
          <h1><img src={view === 'scheduled' ? '/assets/mail-center/calendar.svg' : '/assets/mail-center/mail-multiple.svg'} width={24} height={24} alt="" />{title}</h1>
          <Link className="mail-center__button" href={draftsUrl}>{t('Drafts', 'المسودات')}</Link>
        </header>
        <nav className="mail-center__actions" aria-label={t('Outgoing mail folders', 'مجلدات البريد الصادر')}>
          {folders.map(folder => <Link className={folder.id === view ? 'mail-center__button mail-center__button--primary' : 'mail-center__button'} key={folder.id} href={views[folder.id]}
            aria-current={folder.id === view ? 'page' : undefined}>{folder.label}</Link>)}
        </nav>
        <section className="mail-center__panel">
          {deliveries.data.length > 0 ? <ul className="mail-center__drafts">
            {deliveries.data.map(item => {
              const cancelUrl = item.cancelUrl;
              return <li className="mail-center__panel" key={item.id}>
                <h2 dir="auto">{item.subject}</h2>
                <p><bdi>{item.from}</bdi> · <time dateTime={item.activityAt}>{dates.format(new Date(item.activityAt))}</time></p>
                <p>{labels[item.state] ?? item.state}</p>
                {item.reviewUrl && <Link className="mail-center__button" href={item.reviewUrl}>{t('Review draft to requeue', 'راجع المسودة لإعادتها إلى قائمة الإرسال')}</Link>}
                {cancelUrl && <button type="button" disabled={cancellation.processing} className="mail-center__button" onClick={() => {
                  if (window.confirm(t('Cancel this queued message?', 'هل تريد إلغاء هذه الرسالة؟'))) cancellation.delete(cancelUrl);
                }}>{t('Cancel delivery', 'إلغاء الإرسال')}</button>}
              </li>;
            })}
          </ul> : <p>{empty[view]}</p>}
          {(deliveries.prev_page_url || deliveries.next_page_url) && <nav className="mail-center__actions" aria-label={t('Message pages', 'صفحات الرسائل')}>
            {deliveries.prev_page_url && <Link className="mail-center__button" href={deliveries.prev_page_url}>{t('Previous', 'السابق')}</Link>}
            {deliveries.next_page_url && <Link className="mail-center__button" href={deliveries.next_page_url}>{t('Next', 'التالي')}</Link>}
          </nav>}
        </section>
      </div>
    </MailCenterPage>
  );
}
