import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { AdminNav } from '../../../components/admin/admin-nav';
import { MailCenterPage } from '../../../components/admin/mail-center-page';
import './mail-center.css';

type Provider = { id: string; name: string; connectUrl: string | null };
type Account = {
  id: number; provider: string; address: string; accessExpired: boolean; custom: boolean;
  enabled: boolean; isDefault: boolean; enabledUrl: string; defaultUrl: string;
};
type Props = { providers: Provider[]; accounts: Account[]; result: 'linked' | 'failed' | null; draftsUrl: string; customUrl: string };

export default function MailCenterAccounts({ providers, accounts, result, draftsUrl, customUrl }: Props) {
  const arabic = usePage<{ locale: string }>().props.locale === 'ar';
  const t = (en: string, ar: string) => arabic ? ar : en;
  const linkForm = useForm({});
  const title = t('Mail accounts', 'حسابات البريد');

  return (
    <MailCenterPage>
      <Head title={title} />
      <AdminNav active="Mail Center" />
      <div className="mail-center__surface">
        <header className="mail-center__header">
          <h1><img src="/assets/mail-center/person.svg" width={24} height={24} alt="" />{title}</h1>
          <Link className="mail-center__button" href={draftsUrl}>{t('Drafts', 'المسودات')}</Link>
        </header>
        {result === 'linked' && <p role="status">{t('The mail account was connected.', 'تم ربط حساب البريد.')}</p>}
        {result === 'failed' && <p className="mail-center__errors" role="alert">{t('The account could not be connected. Start a new connection and try again.', 'تعذر ربط الحساب. ابدأ عملية ربط جديدة وحاول مرة أخرى.')}</p>}
        <div className="mail-center__layout">
          <section className="mail-center__panel">
            <h2>{t('Connect an account', 'ربط حساب')}</h2>
            <ul className="mail-center__drafts">
              {providers.map(provider => {
                const url = provider.connectUrl;
                return <li key={provider.id}>
                  <p dir="ltr">{provider.name}</p>
                  {url ? <button className="mail-center__button" type="button" disabled={linkForm.processing} onClick={() => linkForm.post(url)}>
                    {t('Connect', 'ربط')} <span className="sr-only">{provider.name}</span>
                  </button> : <p>{t('Provider setup required', 'يلزم إعداد المزود')}</p>}
                </li>;
              })}
            </ul>
            <CustomAccountForm url={customUrl} t={t} />
          </section>
          <section className="mail-center__panel">
            <h2>{t('Connected accounts', 'الحسابات المرتبطة')}</h2>
            {accounts.length > 0 ? <ul className="mail-center__drafts">
              {accounts.map(account => <li key={account.id}>
                <p dir="ltr">{account.address}</p>
                <small>{account.provider} · {!account.enabled ? t('Disabled', 'معطّل') : account.custom ? t('SMTP and IMAP logins verified', 'تم التحقق من تسجيل الدخول عبر SMTP وIMAP')
                  : account.accessExpired ? t('Access token expired', 'انتهت صلاحية رمز الوصول') : t('Connected', 'متصل')}</small>
                <AccountActions account={account} t={t} />
              </li>)}
            </ul> : <p>{t('No accounts connected.', 'لا توجد حسابات مرتبطة.')}</p>}
          </section>
        </div>
      </div>
    </MailCenterPage>
  );
}


function CustomAccountForm({ url, t }: { url: string; t: (en: string, ar: string) => string }) {
  const form = useForm({ address: '', smtp_host: '', smtp_port: '465', smtp_password: '', imap_host: '', imap_password: '' });

  return (
    <details>
      <summary>{t('Add SMTP and IMAP credentials', 'إضافة بيانات SMTP وIMAP')}</summary>
      <form onSubmit={event => {
        event.preventDefault();
        form.post(url, { preserveScroll: true, onFinish: () => form.reset('smtp_password', 'imap_password') });
      }}>
        <label>{t('Mailbox address and username', 'عنوان البريد واسم المستخدم')}<input dir="ltr" type="email" required value={form.data.address} onChange={event => form.setData('address', event.target.value)} /></label>
        <label>{t('SMTP server', 'خادم SMTP')}<input dir="ltr" required value={form.data.smtp_host} onChange={event => form.setData('smtp_host', event.target.value)} /></label>
        <label>{t('SMTP port', 'منفذ SMTP')}
          <select dir="ltr" value={form.data.smtp_port} onChange={event => form.setData('smtp_port', event.target.value)}>
            <option value="465">465 · TLS</option><option value="587">587 · STARTTLS</option>
          </select>
        </label>
        <label>{t('SMTP credential', 'بيانات اعتماد SMTP')}<input type="password" autoComplete="off" required value={form.data.smtp_password} onChange={event => form.setData('smtp_password', event.target.value)} /></label>
        <label>{t('IMAP server on TLS port 993', 'خادم IMAP على منفذ TLS 993')}<input dir="ltr" required value={form.data.imap_host} onChange={event => form.setData('imap_host', event.target.value)} /></label>
        <label>{t('IMAP credential', 'بيانات اعتماد IMAP')}<input type="password" autoComplete="off" required value={form.data.imap_password} onChange={event => form.setData('imap_password', event.target.value)} /></label>
        {Object.values(form.errors).length > 0 && <ul role="alert" className="mail-center__errors">{Object.values(form.errors).map((error, index) => <li key={index}>{error}</li>)}</ul>}
        <button className="mail-center__button mail-center__button--primary" type="submit" disabled={form.processing}>
          {form.processing ? t('Testing connections…', 'جارٍ اختبار الاتصال…') : t('Test and save account', 'اختبار الاتصال وحفظ الحساب')}
        </button>
      </form>
    </details>
  );
}


function AccountActions({ account, t }: { account: Account; t: (en: string, ar: string) => string }) {
  const state = useForm({ enabled: account.enabled });
  const preferred = useForm({});
  const pending = state.processing || preferred.processing;
  return (
    <div className="mail-center__actions">
      <button type="button" aria-label={t(account.enabled ? 'Disable account' : 'Enable account', account.enabled ? 'تعطيل الحساب' : 'تفعيل الحساب') + ' ' + account.address}
        className="mail-center__button" disabled={pending} onClick={() => {
          state.transform(() => ({ enabled: !account.enabled }));
          state.patch(account.enabledUrl, { preserveScroll: true });
        }}>{account.enabled ? t('Disable', 'تعطيل') : t('Enable', 'تفعيل')}</button>
      {account.isDefault ? <small>{t('Default account', 'الحساب الافتراضي')}</small> : account.enabled && !account.custom &&
        <button type="button" className="mail-center__button" disabled={pending} onClick={() => preferred.post(account.defaultUrl, { preserveScroll: true })}>
          {t('Make default', 'تعيين كافتراضي')}
        </button>}
    </div>
  );
}
