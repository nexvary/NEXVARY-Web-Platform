import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { AdminNav } from '../../../components/admin/admin-nav';
import './mail-center.css';

type Provider = { id: string; name: string; connectUrl: string | null };
type Account = { id: number; provider: string; address: string; accessExpired: boolean };
type Props = { providers: Provider[]; accounts: Account[]; result: 'linked' | 'failed' | null; draftsUrl: string };

export default function MailCenterAccounts({ providers, accounts, result, draftsUrl }: Props) {
  const arabic = usePage<{ locale: string }>().props.locale === 'ar';
  const t = (en: string, ar: string) => arabic ? ar : en;
  const linkForm = useForm({});
  const title = t('Mail accounts', 'حسابات البريد');

  return (
    <main className="mail-center" data-theme="system" dir={arabic ? 'rtl' : 'ltr'}>
      <Head title={title} />
      <AdminNav active="Mail Center" />
      <div className="mail-center__surface">
        <header className="mail-center__header">
          <h1><img src="/assets/mail-center/mail.svg" width={24} height={24} alt="" />{title}</h1>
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
          </section>
          <section className="mail-center__panel">
            <h2>{t('Connected accounts', 'الحسابات المرتبطة')}</h2>
            {accounts.length > 0 ? <ul className="mail-center__drafts">
              {accounts.map(account => <li key={account.id}>
                <p dir="ltr">{account.address}</p>
                <small>{account.provider} · {account.accessExpired ? t('Access token expired', 'انتهت صلاحية رمز الوصول') : t('Connected', 'متصل')}</small>
              </li>)}
            </ul> : <p>{t('No accounts connected.', 'لا توجد حسابات مرتبطة.')}</p>}
          </section>
        </div>
      </div>
    </main>
  );
}
