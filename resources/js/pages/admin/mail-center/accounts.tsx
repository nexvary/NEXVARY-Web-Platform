import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { AdminNav } from '../../../components/admin/admin-nav';
import { MailCenterPage } from '../../../components/admin/mail-center-page';
import './mail-center.css';

type Provider = { id: string; name: string; connectUrl: string | null };
type Account = {
  lastSyncedAt: string | null; syncFailed: boolean;
  sendOnly: boolean; senderVerified: boolean; verifySenderUrl: string | null;
  id: number; provider: string; address: string; accessExpired: boolean; custom: boolean;
  enabled: boolean; isDefault: boolean; enabledUrl: string; defaultUrl: string; disconnectUrl: string;
  inboxUrl: string | null; reconnectUrl: string | null;
};
type Props = { providers: Provider[]; accounts: Account[]; result: 'linked' | 'failed' | 'reconnected' | 'reconnect_mismatch' | 'disconnected' | 'revoked' | 'revoke_unverified' | 'microsoft_manual_revoke' | 'postmark_manual_revoke' | 'sender_verified' | 'sender_unverified' | null; draftsUrl: string; exportUrl: string; customUrl: string; postmarkUrl: string; domainsUrl: string };

export default function MailCenterAccounts({ providers, accounts, result, draftsUrl, exportUrl, customUrl, postmarkUrl, domainsUrl }: Props) {
  const arabic = usePage<{ locale: string }>().props.locale === 'ar';
  const t = (en: string, ar: string) => arabic ? ar : en;
  const linkForm = useForm({});
  const title = t('Mail accounts', 'حسابات البريد');
  const syncTime = new Intl.DateTimeFormat(arabic ? 'ar' : 'en', { dateStyle: 'medium', timeStyle: 'short' });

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
        {result === 'reconnected' && <p role="status">{t('The mail account was reconnected.', 'أُعيد ربط حساب البريد.')}</p>}
        {result === 'reconnect_mismatch' && <p className="mail-center__errors" role="alert">{t('Reconnect the same mailbox you selected in Mail Accounts.', 'أعد ربط صندوق البريد نفسه الذي اخترته في حسابات البريد.')}</p>}
        {result === 'disconnected' && <p role="status">{t('The account and its local mailbox data were removed.', 'أُزيل الحساب وبيانات صندوقه المحلية.')}</p>}
        {result === 'revoked' && <p role="status">{t('The account was removed and Google confirmed revocation.', 'أُزيل الحساب وأكّد Google إلغاء التفويض.')}</p>}
        {result === 'revoke_unverified' && <p role="alert">{t('Local data was removed. Check the app grant in your Google Account.', 'أُزيلت البيانات المحلية. تحقق من تفويض التطبيق في حساب Google.')}</p>}
        {result === 'microsoft_manual_revoke' && <p role="status">{t('Local data was removed. Remove the application grant in your Microsoft account or organization portal.', 'أُزيلت البيانات المحلية. ألغِ تفويض التطبيق من حساب Microsoft أو بوابة المؤسسة.')}</p>}
        {result === 'postmark_manual_revoke' && <p role="status">{t('Local data was removed. Rotate or revoke the token in Postmark.', 'أُزيلت البيانات المحلية. بدّل الرمز أو ألغِه في Postmark.')}</p>}
        {result === 'sender_verified' && <p role="status">{t('The sender domain is verified.', 'تم التحقق من نطاق المرسل.')}</p>}
        {result === 'sender_unverified' && <p role="alert">{t('The sender verification record could not be confirmed in DNS.', 'تعذر تأكيد سجل التحقق من المرسل في DNS.')}</p>}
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
            <PostmarkForm url={postmarkUrl} domainsUrl={domainsUrl} t={t} />
          </section>
          <section className="mail-center__panel">
            <h2>{t('Connected accounts', 'الحسابات المرتبطة')}</h2>
            {accounts.length > 0 ? <ul className="mail-center__drafts">
              {accounts.map(account => <li key={account.id}>
                <p dir="ltr">{account.address}</p>
                <small>{account.provider} · {!account.enabled ? t('Disabled', 'معطّل') : account.custom ? t('SMTP and IMAP logins verified', 'تم التحقق من تسجيل الدخول عبر SMTP وIMAP')
                  : account.sendOnly ? t('Send only', 'إرسال فقط') : account.accessExpired ? t('Stored access expired', 'انتهت صلاحية الوصول المحفوظ') : t('Connected', 'متصل')}</small>
                {!account.sendOnly && <p>
                  {account.lastSyncedAt ? <>
                    {t('Last successful sync', 'آخر مزامنة ناجحة')}{' '}
                    <time dateTime={account.lastSyncedAt}>{syncTime.format(new Date(account.lastSyncedAt))}</time>
                  </> : t('No successful sync yet', 'لم تنجح أي مزامنة بعد')}
                  {account.syncFailed && <> · {t('The latest sync failed', 'تعذرت آخر محاولة مزامنة')}</>}
                </p>}
                {account.custom && <p>
                  {account.senderVerified ? t('Sender domain previously verified.', 'تم التحقق من نطاق المرسل سابقًا.') : t('Publish the sender verification TXT record before sending.', 'انشر سجل TXT للتحقق من المرسل قبل الإرسال.')}
                  {' '}<Link href={domainsUrl}>{t('Domain verification', 'التحقق من النطاق')}</Link>
                </p>}
                <AccountActions account={account} t={t} />
              </li>)}
            </ul> : <p>{t('No accounts connected.', 'لا توجد حسابات مرتبطة.')}</p>}
          </section>
        </div>
        <section className="mail-center__panel">
          <h2>{t('Mail Center data', 'بيانات مركز البريد')}</h2>
          <p>{t('The export contains personal mail data. Store the downloaded file securely.', 'يتضمن التصدير بيانات بريد شخصية. احفظ الملف المنزّل في مكان آمن.')}</p>
          <a href={exportUrl} className="mail-center__button">{t('Download my data', 'تنزيل بياناتي')}</a>
        </section>
      </div>
    </MailCenterPage>
  );
}


function PostmarkForm({ url, domainsUrl, t }: { url: string; domainsUrl: string; t: (en: string, ar: string) => string }) {
  const form = useForm({ address: '', mail_provider_token: '' });
  return (
    <details>
      <summary>Postmark · {t('Send only', 'إرسال فقط')}</summary>
      <p>{t('Use a Postmark Server API Token and an authorized sender on a domain you control.', 'استخدم رمز API لخادم Postmark وعنوان إرسال معتمدًا على نطاق تملكه.')}{' '}
        <Link href={domainsUrl}>{t('Domain verification', 'التحقق من النطاق')}</Link></p>
      <form onSubmit={event => {
        event.preventDefault();
        form.post(url, { preserveScroll: true, onFinish: () => form.reset('mail_provider_token') });
      }}>
        <label>{t('Sender email address', 'عنوان بريد المرسل')}
          <input dir="ltr" type="email" maxLength={254} required value={form.data.address} onChange={event => form.setData('address', event.target.value)} />
        </label>
        <label>{t('Server API Token', 'رمز API للخادم')}
          <input dir="ltr" type="password" autoComplete="off" maxLength={200} required value={form.data.mail_provider_token} onChange={event => form.setData('mail_provider_token', event.target.value)} />
        </label>
        {Object.values(form.errors).length > 0 && <ul className="mail-center__errors" role="alert">{Object.values(form.errors).map(error => <li key={error}>{error}</li>)}</ul>}
        <div className="mail-center__actions">
          <button className="mail-center__button" disabled={form.processing} type="submit">{t('Connect Postmark', 'ربط Postmark')}</button>
        </div>
      </form>
    </details>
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
  const removal = useForm({ disconnect: "" });
  const verification = useForm({});
  const reconnection = useForm({});
  const reconnectUrl = account.reconnectUrl;
  const verifySenderUrl = account.verifySenderUrl;
  const pending = state.processing || preferred.processing || removal.processing || verification.processing || reconnection.processing;
  return (
    <div className="mail-center__actions">
      {account.inboxUrl && <Link href={account.inboxUrl} className="mail-center__button"
        aria-label={t('Open Inbox for', 'افتح البريد الوارد لـ') + ' ' + account.address}>{t('Open Inbox', 'فتح البريد الوارد')}</Link>}
      {reconnectUrl && <button type="button" className="mail-center__button" disabled={pending}
        aria-label={t('Reconnect', 'إعادة ربط') + ' ' + account.address} onClick={() => reconnection.post(reconnectUrl)}>
        {t('Reconnect', 'إعادة الربط')}
      </button>}
      <button type="button" aria-label={t(account.enabled ? 'Disable account' : 'Enable account', account.enabled ? 'تعطيل الحساب' : 'تفعيل الحساب') + ' ' + account.address}
        className="mail-center__button" disabled={pending} onClick={() => {
          state.transform(() => ({ enabled: !account.enabled }));
          state.patch(account.enabledUrl, { preserveScroll: true });
        }}>{account.enabled ? t('Disable', 'تعطيل') : t('Enable', 'تفعيل')}</button>
      {account.isDefault ? <small>{t('Default account', 'الحساب الافتراضي')}</small> : account.enabled && (!account.custom || account.senderVerified) &&
        <button type="button" className="mail-center__button" disabled={pending} onClick={() => preferred.post(account.defaultUrl, { preserveScroll: true })}>
          {t('Make default', 'تعيين كافتراضي')}
        </button>}
      {verifySenderUrl && <button type="button" className="mail-center__button" disabled={pending}
        onClick={() => verification.post(verifySenderUrl, { preserveScroll: true })}>
        {t('Verify sender domain', 'التحقق من نطاق المرسل')}
      </button>}
      {!account.enabled && <button type="button" className="mail-center__button mail-center__button--danger" disabled={pending} onClick={() => {
        if (window.confirm(t('Remove this account, its cached messages and queued deliveries?', 'هل تريد إزالة الحساب ورسائله المخزنة وعمليات الإرسال المنتظرة؟'))) {
          removal.transform(() => ({}));
          removal.delete(account.disconnectUrl, { preserveScroll: true });
        }
      }}>{t('Disconnect account', 'قطع اتصال الحساب')}</button>}
      {removal.errors.disconnect && <p role="alert" className="mail-center__errors">{removal.errors.disconnect}</p>}
    </div>
  );
}
