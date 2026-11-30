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
  limited: boolean;
  rootUrl: string;
  createUrl: string | null;
  folderResult: { ok: boolean; message: string } | null;
  selectedFolder: { name: string; canRead: boolean } | null;
  messages: { subject: string; sender: string; snippet: string; receivedAt: string; unread: boolean; url: string }[];
  moreMessages: boolean;
  folders: { name: string; unread: number | null; hasChildren: boolean; url: string | null }[];
};

export default function MailCenterFolders({ address, draftsUrl, inboxUrl, rootUrl, createUrl, folderResult, labelDirectory, requestFailed, limited, folders, selectedFolder, messages, moreMessages }: Props) {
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
          {requestFailed && <p role="alert">{selectedFolder
            ? t('The provider’s folder contents are unavailable.', 'محتويات المجلد لدى المزوّد غير متاحة.')
            : t('The provider’s folder list is unavailable.', 'قائمة مجلدات المزوّد غير متاحة.')}</p>}
          {limited && <p role="status">{t('Showing the first 50 entries.', 'عرض أول 50 عنصرًا.')}</p>}
          {!selectedFolder && !requestFailed && folders.length === 0 && <p>{t('The provider returned no entries.', 'لم يُرجع المزوّد أي عناصر.')}</p>}
          {folders.length > 0 && <ul className="mail-center__drafts">
            {folders.map((folder, index) => <li key={index}>
              {folder.url ? <Link href={folder.url}><bdi>{folder.name}</bdi></Link> : <bdi>{folder.name}</bdi>}
              {folder.unread !== null && <small>{t('Unread', 'غير مقروء')}{' · '}{numbers.format(folder.unread)}</small>}
              {folder.hasChildren && <small>{t('Contains subfolders', 'يحتوي على مجلدات فرعية')}</small>}
            </li>)}
          </ul>}
        </section>
        {selectedFolder?.canRead && <section className="mail-center__panel" aria-labelledby="folder-messages">
          <h2 id="folder-messages">{t('Messages', 'الرسائل')}</h2>
          {moreMessages && <p role="status">{t('Showing the most recent messages returned in the first batch.', 'تُعرض أحدث الرسائل التي أعادها المزوّد في الدفعة الأولى.')}</p>}
          {!requestFailed && messages.length === 0 && <p>{t('This folder has no messages.', 'هذا المجلد فارغ.')}</p>}
          {messages.length > 0 && <ul className="mail-center__drafts">
            {messages.map(message => <li key={message.url}>
              <Link href={message.url}><bdi>{message.subject || t('(No subject)', '(بلا موضوع)')}</bdi></Link>
              <p><bdi>{message.sender}</bdi>{' · '}<time dateTime={message.receivedAt}>{dates.format(new Date(message.receivedAt))}</time>
                {message.unread && <> · {t('Unread', 'غير مقروءة')}</>}</p>
              {message.snippet && <p dir="auto">{message.snippet}</p>}
            </li>)}
          </ul>}
        </section>}
      </div>
    </MailCenterPage>
  );
}
