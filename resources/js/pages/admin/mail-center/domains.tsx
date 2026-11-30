import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { AdminNav } from '../../../components/admin/admin-nav';
import { MailCenterPage } from '../../../components/admin/mail-center-page';
import './mail-center.css';

type Result = { state: 'lookup_failed' | 'missing' | 'invalid' | 'found' | 'selector_required'; records: string[] };
type Report = { domain: string; selector: string | null; verificationHost: string; challenge: string; verified: boolean; checks: Record<string, Result> };
type Props = { report: Report | null; scanUrl: string; draftsUrl: string };

export default function MailCenterDomains({ report, scanUrl, draftsUrl }: Props) {
  const arabic = usePage<{ locale: string }>().props.locale === 'ar';
  const t = (en: string, ar: string) => arabic ? ar : en;
  const form = useForm({ domain: report?.domain ?? '', selector: report?.selector ?? '' });
  const title = t('Mail domain verification', 'التحقق من نطاقات البريد');
  const labels: Record<Result['state'], string> = {
    found: t('Found', 'موجود'),
    missing: t('Record missing', 'السجل غير موجود'),
    invalid: t('Review the record for missing or conflicting values', 'راجع القيم الناقصة أو المتعارضة في السجل'),
    lookup_failed: t('DNS lookup failed', 'تعذر الاستعلام عن DNS'),
    selector_required: t('Enter your provider’s DKIM selector', 'أدخل محدد DKIM من مزود البريد'),
  };

  return (
    <MailCenterPage>
      <Head title={title} />
      <AdminNav active="Mail Center" />
      <div className="mail-center__surface">
        <header className="mail-center__header">
          <h1><img src="/assets/mail-center/globe.svg" width={24} height={24} alt="" />{title}</h1>
          <Link className="mail-center__button" href={draftsUrl}>{t('Drafts', 'المسودات')}</Link>
        </header>
        <div className="mail-center__layout">
          <section className="mail-center__panel">
            <h2>{t('Check DNS records', 'فحص سجلات DNS')}</h2>
            <form onSubmit={event => { event.preventDefault(); form.post(scanUrl, { preserveScroll: true }); }}>
              <label>{t('Domain name', 'اسم النطاق')}<input dir="ltr" required maxLength={230} value={form.data.domain} onChange={event => form.setData('domain', event.target.value)} /></label>
              <label>{t('DKIM selector', 'محدد DKIM')}<input dir="ltr" maxLength={63} value={form.data.selector} onChange={event => form.setData('selector', event.target.value)} /></label>
              {Object.values(form.errors).length > 0 && <ul className="mail-center__errors" role="alert">{Object.values(form.errors).map((error, i) => <li key={i}>{error}</li>)}</ul>}
              <button type="submit" className="mail-center__button mail-center__button--primary" disabled={form.processing}>
                {form.processing ? t('Checking…', 'جارٍ الفحص…') : t('Check DNS', 'افحص DNS')}
              </button>
            </form>
          </section>
          {report && <section className="mail-center__panel">
            <h2><bdi>{report.domain}</bdi></h2>
            <p role="status">{report.verified ? t('Domain control verified', 'تم التحقق من التحكم بالنطاق') : t('TXT challenge not found', 'لم يُعثر على سجل TXT الخاص بالتحقق')}</p>
            <p>{t('Add this TXT record to prove DNS control, then check again.', 'أضِف سجل TXT هذا لإثبات التحكم في DNS، ثم أعد الفحص.')}</p>
            <dl className="mail-center__preview">
              <dt>{t('Name', 'الاسم')}</dt><dd><bdi>{report.verificationHost}</bdi></dd>
              <dt>{t('Value', 'القيمة')}</dt><dd><bdi>{report.challenge}</bdi></dd>
            </dl>
            <ul className="mail-center__drafts">
              {Object.entries(report.checks).map(([name, check]) => <li key={name}>
                <h3>{name.toUpperCase()}</h3>
                <p>{labels[check.state]}</p>
                <ul>{check.records.map((record, i) => <li key={i}><bdi>{record}</bdi></li>)}</ul>
              </li>)}
            </ul>
          </section>}
        </div>
      </div>
    </MailCenterPage>
  );
}
