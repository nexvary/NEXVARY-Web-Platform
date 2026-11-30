import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { AdminNav } from '../../../components/admin/admin-nav';
import { MailCenterPage } from '../../../components/admin/mail-center-page';
import './mail-center.css';

type Account = { id: number; address: string; syncUrl: string | null; foldersUrl: string | null };
type Message = { id: number; accountId: number; url: string; sender: string; subject: string; snippet: string; receivedAt: string; unread: boolean; starred: boolean };
type SearchForm = {
  mail_search_sender: string;
  mail_search_subject: string;
  mail_search_preview: string;
  mail_search_after: string;
  mail_search_before: string;
};
type Props = {
  accounts: Account[];
  selected: number | null;
  read: 'all' | 'unread' | 'read';
  starred: boolean;
  actionResult: { status: string; message: string } | null;
  sort: 'newest' | 'oldest';
  messages: { data: Message[]; prev_page_url: string | null; next_page_url: string | null };
  search: Partial<SearchForm> | null;
  searchKey: string | null;
  searchLimited: boolean;
  searchUrl: string;
  syncResult: 'succeeded' | 'failed' | 'changed' | 'more' | null;
  indexUrl: string;
  draftsUrl: string;
  accountsUrl: string;
};

export default function MailCenterInbox({ accounts, selected, read, starred, actionResult, sort, messages, search, searchKey, searchLimited, searchUrl, syncResult, indexUrl, draftsUrl, accountsUrl }: Props) {
  const arabic = usePage<{ locale: string }>().props.locale === 'ar';
  const t = (en: string, ar: string) => arabic ? ar : en;
  const title = t('Inbox', 'البريد الوارد');
  const sync = useForm({});
  const [filtering, setFiltering] = useState(false);
  const busy = sync.processing || filtering;
  const account = accounts.find(item => item.id === selected);
  const syncUrl = account?.syncUrl;
  const params = (criteria: { account?: number | string | null; read?: string; sort?: string; star?: boolean } = {}) => {
    const next = { account: selected ?? '', read, sort, star: starred, ...criteria };
    return {
      ...(next.account ? { account: String(next.account) } : {}),
      ...(next.read !== 'all' ? { read: next.read } : {}),
      ...(next.sort !== 'newest' ? { sort: next.sort } : {}),
      ...(next.star ? { star: '1' } : {}),
    };
  };
  const filter = (criteria: Parameters<typeof params>[0]) => {
    router.get(indexUrl, { ...params(criteria), ...(searchKey ? { search: searchKey } : {}) }, {
      preserveScroll: true,
      preserveState: true,
      onStart: () => setFiltering(true),
      onFinish: () => setFiltering(false),
    });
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
                <select value={selected ?? ''} disabled={busy} onChange={event => filter({ account: event.target.value })}>
                  <option value="">{t('All linked accounts', 'جميع الحسابات المرتبطة')}</option>
                  {accounts.map(item => <option key={item.id} value={item.id}>{item.address}</option>)}
                </select>
              </label>
              <label>{t('Read status', 'حالة القراءة')}
                <select value={read} disabled={busy} onChange={event => filter({ read: event.target.value })}>
                  <option value="all">{t('All messages', 'جميع الرسائل')}</option>
                  <option value="unread">{t('Unread', 'غير مقروء')}</option>
                  <option value="read">{t('Read', 'مقروء')}</option>
                </select>
              </label>
              <label>{t('Sort messages', 'ترتيب الرسائل')}
                <select value={sort} disabled={busy} onChange={event => filter({ sort: event.target.value })}>
                  <option value="newest">{t('Newest first', 'الأحدث أولًا')}</option>
                  <option value="oldest">{t('Oldest first', 'الأقدم أولًا')}</option>
                </select>
              </label>
              <label>{t('Star status', 'حالة النجمة')}
                <select value={starred ? 'starred' : 'all'} disabled={busy} onChange={event => filter({ star: event.target.value === 'starred' })}>
                  <option value="all">{t('All messages', 'جميع الرسائل')}</option>
                  <option value="starred">{t('Starred only', 'المميزة بنجمة فقط')}</option>
                </select>
              </label>
              {syncUrl && <button type="button" className="mail-center__button mail-center__button--primary" disabled={busy} onClick={() => sync.post(syncUrl)}>
                {sync.processing ? t('Syncing…', 'جارٍ المزامنة…') : t('Sync Inbox', 'مزامنة البريد الوارد')}
              </button>}
              {account?.foldersUrl && <Link className="mail-center__button" href={account.foldersUrl}>{t('Browse folders', 'تصفّح المجلدات')}</Link>}
              {account && !syncUrl && <p>{t('This account is disabled.', 'هذا الحساب معطّل.')}</p>}
            </div>
          ) : <Link className="mail-center__button" href={accountsUrl}>{t('Connect a mailbox', 'اربط حساب بريد')}</Link>}
          {accounts.length > 0 && <InboxSearch key={searchKey ?? 'new-search'} value={search} disabled={busy} url={searchUrl} filters={params()} clear={() => router.delete(searchUrl + '?' + new URLSearchParams({ ...params(), search: searchKey ?? '' }).toString(), { preserveScroll: true })} t={t} />}
          {actionResult && <p role={actionResult.status === 'succeeded' ? 'status' : 'alert'}>{actionResult.message}</p>}
          {searchLimited && <p role="status">{t('Only the first 1,000 messages in this order were searched. Narrow the date range or select a mailbox.', 'اقتصر البحث على أول ١٬٠٠٠ رسالة بحسب هذا الترتيب. ضيّق النطاق الزمني أو اختر صندوق بريد.')}</p>}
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
                  <p>{message.unread ? t('Unread', 'غير مقروء') : t('Read', 'مقروء')}{message.starred && <> · {t('Starred', 'مميزة بنجمة')}</>} · <bdi>{accounts.find(item => item.id === message.accountId)?.address}</bdi></p>
                  <p dir="auto">{message.snippet}</p>
                </li>
              ))}
            </ul>
          ) : <p>{search
            ? t('No synchronized messages match these filters.', 'لا توجد رسائل متزامنة تطابق عوامل البحث.')
            : t('No synchronized messages on this page.', 'لا توجد رسائل متزامنة في هذه الصفحة.')}</p>}
          {(messages.prev_page_url || messages.next_page_url) && <nav className="mail-center__actions" aria-label={t('Inbox pages', 'صفحات البريد الوارد')}>
            {messages.prev_page_url && <Link className="mail-center__button" href={messages.prev_page_url}>{t('Previous', 'السابق')}</Link>}
            {messages.next_page_url && <Link className="mail-center__button" href={messages.next_page_url}>{t('Next', 'التالي')}</Link>}
          </nav>}
        </section>
      </div>
    </MailCenterPage>
  );
}

function InboxSearch({ value, disabled, url, filters, clear, t }: {
  value: Partial<SearchForm> | null;
  disabled: boolean;
  url: string;
  filters: Record<string, string | number>;
  clear: () => void;
  t: (en: string, ar: string) => string;
}) {
  const form = useForm<SearchForm>({
    mail_search_sender: value?.mail_search_sender ?? '',
    mail_search_subject: value?.mail_search_subject ?? '',
    mail_search_preview: value?.mail_search_preview ?? '',
    mail_search_after: value?.mail_search_after ?? '',
    mail_search_before: value?.mail_search_before ?? '',
  });
  const fields: { key: keyof SearchForm; label: string; type: 'text' | 'date' }[] = [
    { key: 'mail_search_sender', label: t('Sender contains', 'اسم المرسل أو عنوانه يتضمن'), type: 'text' },
    { key: 'mail_search_subject', label: t('Subject contains', 'الموضوع يتضمن'), type: 'text' },
    { key: 'mail_search_preview', label: t('Preview contains', 'المقتطف يتضمن'), type: 'text' },
    { key: 'mail_search_after', label: t('From date (UTC)', 'من تاريخ (UTC)'), type: 'date' },
    { key: 'mail_search_before', label: t('Through date (UTC)', 'حتى تاريخ (UTC)'), type: 'date' },
  ];

  return (
    <details className="mail-center__search" open={value !== null || undefined}>
      <summary>{t('Advanced search', 'بحث متقدم')}</summary>
      <form onSubmit={event => {
        event.preventDefault();
        if (disabled) return;
        const query = new URLSearchParams();
        Object.entries(filters).forEach(([key, current]) => query.set(key, String(current)));
        form.post(query.size ? url + '?' + query.toString() : url, { preserveScroll: true });
      }}>
        {fields.map(field => <label key={field.key}>
          {field.label}
          <input type={field.type} dir={field.type === 'text' ? 'auto' : 'ltr'} maxLength={120} value={form.data[field.key]} onChange={event => form.setData(field.key, event.target.value)} />
          {form.errors[field.key] && <small className="mail-center__errors" role="alert">{form.errors[field.key]}</small>}
        </label>)}
        <div className="mail-center__actions">
          <button className="mail-center__button mail-center__button--primary" type="submit" disabled={disabled || form.processing || !Object.values(form.data).some(item => item.trim())}>{t('Search synchronized messages', 'ابحث في الرسائل المتزامنة')}</button>
          {value && <button className="mail-center__button" type="button" disabled={disabled || form.processing} onClick={clear}>{t('Clear search', 'امسح البحث')}</button>}
        </div>
      </form>
    </details>
  );
}
