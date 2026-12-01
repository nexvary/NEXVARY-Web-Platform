import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { AdminNav } from '../../../components/admin/admin-nav';
import { MailCenterPage } from '../../../components/admin/mail-center-page';
import './mail-center.css';

type Brand = { label: string; color: string; layout: string; font: string; assets: string[] };
type Account = { id: number; address: string; provider: string; brandUrl: string | null; brand: Brand | null };
type Identity = {
  id: number;
  label: string;
  name: string | null;
  accountId: number;
  accountAddress: string;
  alias: string | null;
  replyId: number | null;
  signature: string | null;
  locale: 'en' | 'ar';
  active: boolean;
  defaultForMailbox: boolean;
  defaultUrl: string | null;
  updateUrl: string;
};
type Props = { aliasesEnabled: boolean; accounts: Account[]; identities: Identity[]; draftsUrl: string; accountsUrl: string; storeUrl: string };
type Translate = (en: string, ar: string) => string;

export default function MailCenterIdentities({ accounts, identities, draftsUrl, accountsUrl, storeUrl, aliasesEnabled }: Props) {
  const arabic = usePage<{ locale: string }>().props.locale === 'ar';
  const t: Translate = (en, ar) => arabic ? ar : en;
  const title = t('Sender identities', 'هويات الإرسال');

  return (
    <MailCenterPage>
      <Head title={title} />
      <AdminNav active="Mail Center" />
      <div className="mail-center__surface">
        <header className="mail-center__header">
          <h1><img src="/assets/mail-center/document.svg" width={24} height={24} alt="" />{title}</h1>
          <Link className="mail-center__button" href={draftsUrl}>{t('Drafts', 'المسودات')}</Link>
        </header>
        <div className="mail-center__layout">
          <section className="mail-center__panel">
            <h2>{t('New identity', 'هوية جديدة')}</h2>
            {accounts.length > 0 ? <IdentityForm aliasesEnabled={aliasesEnabled} accounts={accounts} url={storeUrl} t={t} /> : (
              <Link className="mail-center__button" href={accountsUrl}>{t('Connect a mailbox', 'اربط حساب بريد')}</Link>
            )}
          </section>
          <section className="mail-center__panel">
            <h2>{t('Saved identities', 'الهويات المحفوظة')}</h2>
            {identities.length === 0 && <p>{t('No identities saved.', 'لا توجد هويات محفوظة.')}</p>}
            {identities.map(identity => (
              <details key={identity.id}>
                <summary>{identity.label} · <bdi>{identity.alias ?? identity.accountAddress}</bdi></summary>
                {identity.defaultUrl && <DefaultIdentity url={identity.defaultUrl} preferred={identity.defaultForMailbox} t={t} />}
                <IdentityForm aliasesEnabled={aliasesEnabled} accounts={accounts} url={identity.updateUrl} identity={identity} t={t} />
              </details>
            ))}
          </section>
        </div>
        {accounts.some(account => account.brandUrl) && <section className="mail-center__panel">
          <h2>{t('Mailbox branding', 'الهوية البصرية لصناديق البريد')}</h2>
          <p>{t('Apply a layout and visual identity to rich-text mail sent from this mailbox.', 'طبّق تصميمًا وهوية بصرية على البريد المنسق المرسل من هذا الصندوق.')}</p>
          {accounts.filter(account => account.brandUrl).map(account => <details key={account.id}>
            <summary><bdi>{account.address}</bdi></summary>
            <BrandForm account={account} t={t} />
          </details>)}
        </section>}
      </div>
    </MailCenterPage>
  );
}

function BrandForm({ account, t }: { account: Account; t: Translate }) {
  const form = useForm({
    enabled: Boolean(account.brand), label: account.brand?.label ?? '', color: account.brand?.color ?? '#245a81',
    font: account.brand?.font ?? 'Arial', layout: account.brand?.layout ?? 'letter',
    logo: null as File | null, seal: null as File | null, remove_logo: false, remove_seal: false,
  });

  return <form onSubmit={event => {
    event.preventDefault();
    if (account.brandUrl) form.post(account.brandUrl, {
      forceFormData: true, preserveScroll: true,
      onSuccess: () => { form.setData(data => ({ ...data, logo: null, seal: null, remove_logo: false, remove_seal: false })); },
    });
  }}>
    <label><input className="mail-center__checkbox" type="checkbox" checked={form.data.enabled} onChange={event => form.setData('enabled', event.target.checked)} />
      {t('Use mailbox branding', 'استخدم هوية صندوق البريد')}
    </label>
    {form.data.enabled && <>
      <label>{t('Brand heading', 'اسم الهوية')}<input required maxLength={80} value={form.data.label} onChange={event => form.setData('label', event.target.value)} /></label>
      <label>{t('Accent color', 'اللون المميز')}<input type="color" value={form.data.color} onChange={event => form.setData('color', event.target.value)} /></label>
      <label>{t('Font', 'الخط')}<select value={form.data.font} onChange={event => form.setData('font', event.target.value)}>
        {['Arial', 'Georgia', 'Verdana'].map(font => <option key={font}>{font}</option>)}
      </select></label>
      <label>{t('Layout', 'التصميم')}<select value={form.data.layout} onChange={event => form.setData('layout', event.target.value)}>
        <option value="letter">{t('Letter', 'رسالة')}</option><option value="card">{t('Card', 'بطاقة')}</option><option value="banner">{t('Banner', 'شريط علوي')}</option>
      </select></label>
      {(['logo', 'seal'] as const).map(slot => <div key={slot}>
        <label>{slot === 'logo' ? t('Logo', 'الشعار') : t('Seal', 'الختم')}
          <input type="file" accept="image/png,image/jpeg" onChange={event => form.setData(slot, event.target.files?.[0] ?? null)} />
        </label>
        {account.brand?.assets.includes(slot) && <label><input type="checkbox" className="mail-center__checkbox"
          checked={form.data[`remove_${slot}`]} onChange={event => form.setData(`remove_${slot}`, event.target.checked)} />
          {slot === 'logo' ? t('Remove saved logo', 'أزل الشعار المحفوظ') : t('Remove saved seal', 'أزل الختم المحفوظ')}
        </label>}
      </div>)}
      <p>{t('PNG or JPEG, up to 32 KiB per image.', 'PNG أو JPEG حتى 32 كيبيبايت للصورة.')}</p>
    </>}
    {Object.values(form.errors).length > 0 && <p role="alert">{Object.values(form.errors).join(' ')}</p>}
    {form.recentlySuccessful && <p role="status">{t('Mailbox branding saved.', 'حُفظت الهوية البصرية لصندوق البريد.')}</p>}
    <button className="mail-center__button" disabled={form.processing}>{t('Save mailbox branding', 'احفظ هوية صندوق البريد')}</button>
  </form>;
}

function DefaultIdentity({ url, preferred, t }: { url: string; preferred: boolean; t: Translate }) {
  const form = useForm({ preferred: !preferred });
  return <form onSubmit={event => {
    event.preventDefault();
    form.transform(() => ({ preferred: !preferred }));
    form.put(url, { preserveScroll: true });
  }}>
    {preferred && <p role="status">{t('Default for this mailbox', 'الهوية الافتراضية لهذا الحساب')}</p>}
    <button type="submit" className="mail-center__button" disabled={form.processing}>
      {preferred ? t('Clear mailbox default', 'أزل الاختيار الافتراضي للحساب') : t('Make mailbox default', 'اجعلها الافتراضية لهذا الحساب')}
    </button>
    {Object.values(form.errors).length > 0 && <p role="alert">{Object.values(form.errors).join(' ')}</p>}
  </form>;
}

function IdentityForm({ accounts, url, identity, t, aliasesEnabled }: { aliasesEnabled: boolean; accounts: Account[]; url: string; identity?: Identity; t: Translate }) {
  const form = useForm({
    label: identity?.label ?? '',
    display_name: identity?.name ?? '',
    mail_account_id: identity?.accountId?.toString() ?? '',
    sender_alias: identity?.alias ?? '',
    reply_account_id: identity?.replyId?.toString() ?? '',
    mail_signature: identity?.signature ?? '',
    locale: identity?.locale ?? 'en',
    active: identity?.active ?? true,
  });
  const deletion = useForm({});
  const busy = form.processing || deletion.processing;
  return (
    <form onSubmit={event => {
      event.preventDefault();
      form.submit(identity ? 'put' : 'post', url, { preserveScroll: true, onSuccess: () => { if (!identity) form.reset(); } });
    }}>
      <label>{t('Identity label', 'اسم الهوية')}<input required maxLength={100} value={form.data.label} onChange={event => form.setData('label', event.target.value)} /></label>
      <label>{t('Display name', 'الاسم الظاهر')}<input maxLength={100} value={form.data.display_name} onChange={event => form.setData('display_name', event.target.value)} /></label>
      <label>{t('Verified from address', 'عنوان المرسل المتحقق منه')}
        <select dir="ltr" required value={form.data.mail_account_id} onChange={event => form.setData(data => ({ ...data, mail_account_id: event.target.value, sender_alias: '' }))}>
          <option value="">{t('Select a mailbox', 'اختر حساب بريد')}</option>
          {accounts.map(account => <option key={account.id} value={account.id}>{account.address}</option>)}
        </select>
      </label>
      {(identity?.alias || (aliasesEnabled && accounts.find(account => String(account.id) === form.data.mail_account_id)?.provider === 'google')) &&
        <label>{t('Optional verified Gmail alias', 'عنوان Gmail بديل مختياري معتمد')}
          <input type="email" dir="ltr" maxLength={254} value={form.data.sender_alias} onChange={event => form.setData('sender_alias', event.target.value)} />
        </label>}
      <label>{t('Reply-to', 'عنوان الرد')}
        <select dir="ltr" value={form.data.reply_account_id} onChange={event => form.setData('reply_account_id', event.target.value)}>
          <option value="">{t('Use the from address', 'استخدم عنوان المرسل')}</option>
          {accounts.map(account => <option key={account.id} value={account.id}>{account.address}</option>)}
        </select>
      </label>
      <label>{t('Default language', 'اللغة الافتراضية')}
        <select value={form.data.locale} onChange={event => form.setData('locale', event.target.value === 'ar' ? 'ar' : 'en')}>
          <option value="en">English</option><option value="ar">العربية</option>
        </select>
      </label>
      <label>{t('Signature', 'التوقيع')}<textarea dir="auto" maxLength={3000} rows={3} value={form.data.mail_signature} onChange={event => form.setData('mail_signature', event.target.value)} /></label>
      <label><input className="mail-center__checkbox" type="checkbox" checked={form.data.active} onChange={event => form.setData('active', event.target.checked)} /> {t('Active', 'نشطة')}</label>
      {Object.values(form.errors).length > 0 && <ul role="alert" className="mail-center__errors">{Object.values(form.errors).map((error, i) => <li key={i}>{error}</li>)}</ul>}
      {form.recentlySuccessful && <p role="status">{t('Identity saved.', 'حُفظت الهوية.')}</p>}
      <div className="mail-center__actions">
        <button className="mail-center__button mail-center__button--primary" type="submit" disabled={busy}>{t('Save identity', 'حفظ الهوية')}</button>
        {identity && <button className="mail-center__button mail-center__button--danger" type="button" disabled={busy} onClick={() => {
          if (window.confirm(t('Delete this sender identity?', 'هل تريد حذف هوية الإرسال؟'))) deletion.delete(url, { preserveScroll: true });
        }}>{t('Delete identity', 'حذف الهوية')}</button>}
      </div>
    </form>
  );
}
