import { Head, Link, usePage } from '@inertiajs/react';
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
  folders: { name: string; unread: number | null; hasChildren: boolean }[];
};

export default function MailCenterFolders({ address, draftsUrl, inboxUrl, labelDirectory, requestFailed, limited, folders }: Props) {
  const arabic = usePage<{ locale: string }>().props.locale === 'ar';
  const t = (en: string, ar: string) => arabic ? ar : en;
  const title = labelDirectory ? t('Mailbox labels', 'تصنيفات البريد') : t('Mailbox folders', 'مجلدات البريد');
  const numbers = new Intl.NumberFormat(arabic ? 'ar' : 'en');

  return (
    <MailCenterPage>
      <Head title={title} />
      <AdminNav active="Mail Center" />
      <div className="mail-center__surface">
        <header className="mail-center__header">
          <h1>{title}</h1>
          <Link className="mail-center__button" href={inboxUrl}>{t('Inbox', 'البريد الوارد')}</Link>
          <Link className="mail-center__button" href={draftsUrl}>{t('Drafts', 'المسودات')}</Link>
        </header>
        <section className="mail-center__panel">
          <p><bdi>{address}</bdi></p>
          {requestFailed && <p role="alert">{t('The provider’s folder list is unavailable.', 'قائمة مجلدات المزوّد غير متاحة.')}</p>}
          {limited && <p role="status">{t('Showing the first 50 entries.', 'عرض أول 50 عنصرًا.')}</p>}
          {!requestFailed && folders.length === 0 && <p>{t('The provider returned no entries.', 'لم يُرجع المزوّد أي عناصر.')}</p>}
          {folders.length > 0 && <ul className="mail-center__drafts">
            {folders.map((folder, index) => <li key={index}>
              <bdi>{folder.name}</bdi>
              {folder.unread !== null && <small>{t('Unread', 'غير مقروء')}{' · '}{numbers.format(folder.unread)}</small>}
              {folder.hasChildren && <small>{t('Contains subfolders', 'يحتوي على مجلدات فرعية')}</small>}
            </li>)}
          </ul>}
        </section>
      </div>
    </MailCenterPage>
  );
}
