import { Head, Link, usePage } from '@inertiajs/react';
import { AdminNav } from '../../../components/admin/admin-nav';
import { MailCenterPage } from '../../../components/admin/mail-center-page';
import './mail-center.css';

type Props = {
  counts: Record<string, number>;
  history: { day: string; received: number }[];
  providers: { id: string; label: string; accounts: number; expired: number }[];
  draftsUrl: string;
};

export default function MailCenterDashboard({ counts, history, providers, draftsUrl }: Props) {
  const arabic = usePage<{ locale: string }>().props.locale === 'ar';
  const t = (en: string, ar: string) => arabic ? ar : en;
  const locale = arabic ? 'ar' : 'en';
  const title = t('Mail statistics', 'إحصائيات البريد');
  const number = new Intl.NumberFormat(locale);
  const date = new Intl.DateTimeFormat(locale, { month: 'short', day: 'numeric', timeZone: 'UTC' });
  const high = Math.max(1, ...history.map(({ received }) => received));
  const labels: Record<string, string> = {
    drafts: t('Drafts', 'المسودات'), inbox: t('Synced incoming', 'الوارد المتزامن'),
    unread: t('Unread', 'غير مقروء'), accounts: t('Linked accounts', 'الحسابات المرتبطة'),
    scheduled: t('Scheduled', 'المجدولة'), accepted: t('Provider accepted', 'قبلها المزود'),
    failed: t('Failed', 'الفاشلة'), deferred: t('Needs review', 'قيد المراجعة'),
  };

  return (
    <MailCenterPage>
      <Head title={title} />
      <AdminNav active="Mail Center" />
      <div className="mail-center__surface">
        <header className="mail-center__header">
          <h1><img src="/assets/mail-center/data-pie.svg" width={24} height={24} alt="" />{title}</h1>
          <Link className="mail-center__button" href={draftsUrl}>{t('Drafts', 'المسودات')}</Link>
        </header>
        <section className="mail-center__panel">
          <h2>{t('Mailbox activity', 'نشاط صناديق البريد')}</h2>
          <dl className="mail-center__metrics">
            {Object.entries(counts).map(([key, value]) => <div key={key}><dt>{labels[key] ?? key}</dt><dd>{number.format(value)}</dd></div>)}
          </dl>
        </section>
        <div className="mail-center__layout mail-center__attachments">
          <section className="mail-center__panel">
            <h2>{t('Linked providers', 'المزودون المرتبطون')}</h2>
            {providers.length > 0 ? <ul className="mail-center__drafts">
              {providers.map(provider => <li key={provider.id}>
                <p><bdi>{provider.label}</bdi> · {number.format(provider.accounts)} {t('accounts', 'حساب')}</p>
                {provider.expired > 0 && <small>{number.format(provider.expired)} {t('expired access tokens', 'رمز وصول منتهي الصلاحية')}</small>}
              </li>)}
            </ul> : <p>{t('No linked accounts.', 'لا توجد حسابات مرتبطة.')}</p>}
          </section>
          <section className="mail-center__panel">
            <h2>{t('Last 7 days of synced incoming mail', 'الوارد المتزامن خلال آخر 7 أيام')}</h2>
            <ul className="mail-center__chart">
              {history.map(day => {
                const dateLabel = date.format(new Date(day.day));
                return <li key={day.day}>
                  <time dateTime={day.day}>{dateLabel}</time>
                  <meter min={0} max={high} value={day.received} aria-label={dateLabel} />
                  <span>{number.format(day.received)}</span>
                </li>;
              })}
            </ul>
          </section>
        </div>
      </div>
    </MailCenterPage>
  );
}
