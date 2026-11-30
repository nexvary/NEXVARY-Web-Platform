import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { AdminNav } from '../../../components/admin/admin-nav';
import { MailCenterPage } from '../../../components/admin/mail-center-page';
import './mail-center.css';

type Account = { id: number; address: string; syncUrl: string | null; foldersUrl: string | null };
type Message = { id: number; accountId: number; url: string; sender: string; subject: string; snippet: string; receivedAt: string; unread: boolean };
type Props = {
  accounts: Account[];
  selected: number | null;
  read: 'all' | 'unread' | 'read';
  sort: 'newest' | 'oldest';
  messages: { data: Message[]; prev_page_url: string | null; next_page_url: string | null };
  syncResult: 'succeeded' | 'failed' | 'changed' | 'more' | null;
  indexUrl: string;
  draftsUrl: string;
  accountsUrl: string;
};

export default function MailCenterInbox({ accounts, selected, read, sort, messages, syncResult, indexUrl, draftsUrl, accountsUrl }: Props) {
  const arabic = usePage<{ locale: string }>().props.locale === 'ar';
  const t = (en: string, ar: string) => arabic ? ar : en;
  const title = t('Inbox', 'البريد الوارد');
  const sync = useForm({});
  const account = accounts.find(item => item.id === selected);
  const syncUrl = account?.syncUrl;
  const filter = (criteria: { account?: number | string | null; read?: string; sort?: string }) => {
    const next = { account: selected ?? '', read, sort, ...criteria };
    router.get(indexUrl, {
      ...(next.account ? { account: next.account } : {}),
      ...(next.read !== 'all' ? { read: next.read } : {}),
      ...(next.sort !== 'newest' ? { sort: next.sort } : {}),
    }, { preserveScroll: true });
  };
  const dates = new Intl.DateTimeFormat(arabic ? 'ar' : 'en', { dateStyle: 'medium', timeStyle: 'short' });

  return (
    <MailCenterPage>
      <Head title={title} />
      <AdminNav active="Mail Center" />
      <div className="mail-center__surface">
        <header className="mail-center__header">
          <h1><img src="/assets/mail-center/mail-multiple.svg" width={24} height={24} alt="" />{title}</h1>
          <Link className="mail-center__button" href={draftsUrl}>{t('Drafts', 'المسودات')}</Link>
        </header>
        <section className="mail-center__panel">
          {accounts.length > 0 ? (
            <div className="mail-center__actions">
              <label>{t('Mailbox', 'صندوق البريد')}
                <select value={selected ?? ''} disabled={sync.processing} onChange={event => filter({ account: event.target.value })}>
                  <option value="">{t('All linked accounts', 'جميع الحسابات المرتبطة')}</option>
                  {accounts.map(item => <option key={item.id} value={item.id}>{item.address}</option>)}
                </select>
              </label>
              <label>{t('Read status', 'حالة القراءة')}
                <select value={read} disabled={sync.processing} onChange={event => filter({ read: event.target.value })}>
                  <option value="all">{t('All messages', 'جميع الرسائل')}</option>
                  <option value="unread">{t('Unread', 'غير مقروء')}</option>
                  <option value="read">{t('Read', 'مقروء')}</option>
                </select>
              </label>
              <label>{t('Sort messages', 'ترتيب الرسائل')}
                <select value={sort} disabled={sync.processing} onChange={event => filter({ sort: event.target.value })}>
                  <option value="newest">{t('Newest first', 'الأحدث أولًا')}</option>
                  <option value="oldest">{t('Oldest first', 'الأقدم أولًا')}</option>
                </select>
              </label>
              {syncUrl && <button type="button" className="mail-center__button mail-center__button--primary" disabled={sync.processing} onClick={() => sync.post(syncUrl)}>
                {sync.processing ? t('Syncing…', 'جارٍ المزامنة…') : t('Sync Inbox', 'مزامنة البريد الوارد')}
              </button>}
              {account?.foldersUrl && <Link className="mail-center__button" href={account.foldersUrl}>{t('Browse folders', 'تصفّح المجلدات')}</Link>}
              {account && !syncUrl && <p>{t('This account is disabled.', 'هذا الحساب معطّل.')}</p>}
            </div>
          ) : <Link className="mail-center__button" href={accountsUrl}>{t('Connect a mailbox', 'اربط حساب بريد')}</Link>}
          {syncResult === 'succeeded' && <p role="status">{t('Inbox synchronized.', 'تمت مزامنة البريد الوارد.')}</p>}
          {syncResult === 'more' && <p role="status">{t('Batch synchronized. Select Sync again to continue.', 'تمت مزامنة الدفعة. اختر المزامنة مجددًا للمتابعة.')}</p>}
          {syncResult === 'changed' && <p role="status">{t('The mailbox changed during synchronization. Try again.', 'تغيّر صندوق البريد أثناء المزامنة. حاول مجددًا.')}</p>}
          {syncResult === 'failed' && <p role="alert" className="mail-center__errors">{t('Sync failed. Reconnect the mailbox if its access has expired.', 'تعذرت المزامنة. أعد ربط الحساب إذا انتهت صلاحية الوصول.')}</p>}
          {messages.data.length > 0 ? (
            <ul className="mail-center__drafts">
              {messages.data.map(message => (
                <li key={message.id} className="mail-center__panel">
                  <h2 dir="auto"><Link href={message.url}>{message.subject || t('(No subject)', '(بلا موضوع)')}</Link></h2>
                  <p><bdi>{message.sender}</bdi> · <time dateTime={message.receivedAt}>{dates.format(new Date(message.receivedAt))}</time></p>
                  <p>{message.unread ? t('Unread', 'غير مقروء') : t('Read', 'مقروء')} · <bdi>{accounts.find(item => item.id === message.accountId)?.address}</bdi></p>
                  <p dir="auto">{message.snippet}</p>
                </li>
              ))}
            </ul>
          ) : <p>{t('No synchronized messages on this page.', 'لا توجد رسائل متزامنة في هذه الصفحة.')}</p>}
          {(messages.prev_page_url || messages.next_page_url) && <nav className="mail-center__actions" aria-label={t('Inbox pages', 'صفحات البريد الوارد')}>
            {messages.prev_page_url && <Link className="mail-center__button" href={messages.prev_page_url}>{t('Previous', 'السابق')}</Link>}
            {messages.next_page_url && <Link className="mail-center__button" href={messages.next_page_url}>{t('Next', 'التالي')}</Link>}
          </nav>}
        </section>
      </div>
    </MailCenterPage>
  );
}
