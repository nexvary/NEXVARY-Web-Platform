import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { AdminNav } from '../../../components/admin/admin-nav';
import { MailCenterPage } from '../../../components/admin/mail-center-page';
import './mail-center.css';

type Props = {
  address: string;
  draftsUrl: string;
  inboxUrl: string;
  labelDirectory: boolean;
  requestFailed: boolean;
  messagesFailed: boolean;
  readOnlyMessages: boolean;
  nextDirectoryUrl: string | null;
  firstDirectoryUrl: string | null;
  nextMessagesUrl: string | null;
  firstMessagesUrl: string | null;
  actionResult: { status: string; message: string } | null;
  limited: boolean;
  rootUrl: string;
  createUrl: string | null;
  folderResult: { ok: boolean; message: string } | null;
  selectedFolder: { name: string; canRead: boolean } | null;
  messages: { subject: string; sender: string; snippet: string; receivedAt: string; unread: boolean; url: string }[];
  moreMessages: boolean;
  folders: { name: string; unread: number | null; hasChildren: boolean; url: string | null }[];
};

export default function MailCenterFolders({
  address, draftsUrl, inboxUrl, rootUrl, createUrl, folderResult, labelDirectory, requestFailed, messagesFailed, limited,
  readOnlyMessages, folders, selectedFolder, messages, moreMessages, nextDirectoryUrl, firstDirectoryUrl,
  nextMessagesUrl, firstMessagesUrl, actionResult,
}: Props) {
  const arabic = usePage<{ locale: string }>().props.locale === 'ar';
  const t = (en: string, ar: string) => arabic ? ar : en;
  const creation = useForm({ mail_folder_name: '' });
  const dates = new Intl.DateTimeFormat(arabic ? 'ar' : 'en', { dateStyle: 'medium', timeStyle: 'short' });
  const title = selectedFolder?.name ?? (labelDirectory ? t('Mailbox labels', 'تصنيفات البريد') : t('Mailbox folders', 'مجلدات البريد'));
  const numbers = new Intl.NumberFormat(arabic ? 'ar' : 'en');

  return (
    <MailCenterPage>
      <Head title={title} />
      <AdminNav active="Mail Center" />
      <div className="mail-center__surface">
        <header className="mail-center__header">
          <h1 dir="auto">{title}</h1>
          {selectedFolder && <Link className="mail-center__button" href={rootUrl}>{t('Folder directory', 'دليل المجلدات')}</Link>}
          <Link className="mail-center__button" href={inboxUrl}>{t('Inbox', 'البريد الوارد')}</Link>
          <Link className="mail-center__button" href={draftsUrl}>{t('Drafts', 'المسودات')}</Link>
        </header>
        <section className="mail-center__panel">
          <p><bdi>{address}</bdi></p>
          {readOnlyMessages && <p>{t(
            'IMAP folder messages are read-only. Open a synchronized Inbox message to change its read status or star.',
            'رسائل مجلدات IMAP للقراءة فقط. افتح رسالة متزامنة من البريد الوارد لتغيير حالة القراءة أو النجمة.',
          )}</p>}
          {createUrl && <form onSubmit={event => {
            event.preventDefault();
            creation.post(createUrl, { preserveScroll: true });
          }}>
            <label htmlFor="mail-folder-name">{labelDirectory ? t('New label name', 'اسم التصنيف الجديد') : t('New folder name', 'اسم المجلد الجديد')}</label>
            <input id="mail-folder-name" dir="auto" maxLength={100} value={creation.data.mail_folder_name} onChange={event => creation.setData('mail_folder_name', event.target.value)} required />
            <div className="mail-center__actions">
              <button type="submit" className="mail-center__button" disabled={creation.processing}>{labelDirectory ? t('Create label', 'إنشاء تصنيف') : t('Create folder', 'إنشاء مجلد')}</button>
            </div>
            {creation.errors.mail_folder_name && <p role="alert" className="mail-center__errors">{creation.errors.mail_folder_name}</p>}
          </form>}
          {folderResult && <p role={folderResult.ok ? 'status' : 'alert'}>{folderResult.message}</p>}
          {requestFailed && <p role="alert">{t('The provider’s folder list is unavailable.', 'قائمة مجلدات المزوّد غير متاحة.')}</p>}
          {limited && !nextDirectoryUrl && <p>{t('The folder list is limited. More entries are available in your provider’s mailbox.', 'قائمة المجلدات محدودة. تتوفر عناصر أخرى في صندوق البريد لدى المزوّد.')}</p>}
          {!selectedFolder && !requestFailed && folders.length === 0 && <p>{t('The provider returned no entries.', 'لم يُرجع المزوّد أي عناصر.')}</p>}
          {folders.length > 0 && <ul className="mail-center__drafts">
            {folders.map((folder, index) => <li key={index}>
              {folder.url ? <Link href={folder.url}><bdi>{folder.name}</bdi></Link> : <bdi>{folder.name}</bdi>}
              {folder.unread !== null && <small>{t('Unread', 'غير مقروء')}{' · '}{numbers.format(folder.unread)}</small>}
              {folder.hasChildren && <small>{t('Contains subfolders', 'يحتوي على مجلدات فرعية')}</small>}
            </li>)}
          </ul>}
          {(firstDirectoryUrl || nextDirectoryUrl) && <nav className="mail-center__actions" aria-label={t('Folder pages', 'صفحات المجلدات')}>
            {firstDirectoryUrl && <Link className="mail-center__button" href={firstDirectoryUrl}>{t('First folder page', 'أول صفحة للمجلدات')}</Link>}
            {nextDirectoryUrl && <Link className="mail-center__button" href={nextDirectoryUrl}>{t('More folders', 'مزيد من المجلدات')}</Link>}
          </nav>}
        </section>
        {selectedFolder?.canRead && <section className="mail-center__panel" aria-labelledby="folder-messages">
          <h2 id="folder-messages">{t('Messages', 'الرسائل')}</h2>
          {actionResult && <p role={actionResult.status === 'succeeded' ? 'status' : 'alert'}>{actionResult.message}</p>}
          {messagesFailed && <p role="alert">{t('The provider’s folder contents are unavailable.', 'محتويات المجلد لدى المزوّد غير متاحة.')}</p>}
          {moreMessages && !nextMessagesUrl && <p>{readOnlyMessages
            ? t('Showing up to five recent messages. Open your provider’s mailbox for more.', 'تُعرض حتى خمس رسائل حديثة. افتح صندوق البريد لدى المزوّد لعرض المزيد.')
            : t('More messages are available in your provider’s mailbox.', 'تتوفر رسائل أخرى في صندوق البريد لدى المزوّد.')}</p>}
          {!messagesFailed && messages.length === 0 && <p>{t('No messages on this page.', 'لا توجد رسائل في هذه الصفحة.')}</p>}
          {messages.length > 0 && <ul className="mail-center__drafts">
            {messages.map(message => <li key={message.url}>
              <Link href={message.url}><bdi>{message.subject || t('(No subject)', '(بلا موضوع)')}</bdi></Link>
              <p><bdi>{message.sender}</bdi>{' · '}<time dateTime={message.receivedAt}>{dates.format(new Date(message.receivedAt))}</time>
                {message.unread && <> · {t('Unread', 'غير مقروءة')}</>}</p>
              {message.snippet && <p dir="auto">{message.snippet}</p>}
            </li>)}
          </ul>}
          {(firstMessagesUrl || nextMessagesUrl) && <nav className="mail-center__actions" aria-label={t('Message pages', 'صفحات الرسائل')}>
            {firstMessagesUrl && <Link className="mail-center__button" href={firstMessagesUrl}>{t('First message page', 'أول صفحة للرسائل')}</Link>}
            {nextMessagesUrl && <Link className="mail-center__button" href={nextMessagesUrl}>{t('More messages', 'مزيد من الرسائل')}</Link>}
          </nav>}
        </section>}
      </div>
    </MailCenterPage>
  );
}
