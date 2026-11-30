import { Head, Link, usePage } from '@inertiajs/react';
import { AdminNav } from '../../../components/admin/admin-nav';
import { MailCenterPage } from '../../../components/admin/mail-center-page';
import './mail-center.css';

type Props = {
  message: {
    subject: string;
    sender: string;
    snippet: string;
    body: string | null;
    attachments: { name: string; size: number; url: string }[];
    headers: { name: string; value: string }[];
    providerAvailable: boolean;
  };
  conversation: { id: number; subject: string; sender: string; receivedAt: string; url: string }[];
  inboxUrl: string;
};

export default function MailCenterMessage({ message, conversation, inboxUrl }: Props) {
  const arabic = usePage<{ locale: string }>().props.locale === 'ar';
  const t = (en: string, ar: string) => arabic ? ar : en;
  const subject = message.subject || t('(No subject)', '(بلا موضوع)');
  const timestamps = new Intl.DateTimeFormat(arabic ? 'ar' : 'en', { dateStyle: 'medium', timeStyle: 'short' });

  return (
    <MailCenterPage>
      <Head title={t('Read message', 'قراءة الرسالة')} />
      <AdminNav active="Mail Center" />
      <div className="mail-center__surface">
        <header className="mail-center__header">
          <h1 dir="auto">{subject}</h1>
          <Link className="mail-center__button" href={inboxUrl}>{t('Inbox', 'البريد الوارد')}</Link>
        </header>
        <article className="mail-center__panel">
          <p>{t('From', 'من')} <bdi>{message.sender}</bdi></p>
          {!message.providerAvailable && <p role="status">{t('The provider details are unavailable. Showing the saved summary.', 'تفاصيل المزود غير متاحة. يظهر الملخص المحفوظ.')}</p>}
          {message.providerAvailable && message.body === null && <p>{t('A readable message body is unavailable. Showing the saved summary.', 'نص الرسالة غير متاح للقراءة. يظهر الملخص المحفوظ.')}</p>}
          <div className="mail-center__message-body whitespace-pre-wrap" dir="auto">{message.body ?? message.snippet}</div>
          {message.attachments.length > 0 && <section>
            <h2>{t('Attachments', 'المرفقات')}</h2>
            <ul>
              {message.attachments.map(file => <li key={file.url}>
                <a href={file.url} download><bdi>{file.name}</bdi></a>
                {' · '}{Math.ceil(file.size / 1024)} KiB
              </li>)}
            </ul>
          </section>}
          <details>
            <summary>{t('Provider message headers', 'ترويسات الرسالة من المزود')}</summary>
            {message.headers.length ? <dl className="mail-center__preview">
              {message.headers.map((header, i) => (
                <div className="mail-center__header-row" key={i}>
                  <dt dir="ltr">{header.name}</dt><dd dir="ltr" className="whitespace-pre-wrap">{header.value}</dd>
                </div>
              ))}
            </dl> : <p>{t('No provider headers are available for this message.', 'لا تتوفر ترويسات من المزود لهذه الرسالة.')}</p>}
          </details>
        </article>
        {conversation.length > 0 && <section className="mail-center__panel" aria-labelledby="mail-conversation">
          <h2 id="mail-conversation">{t('Related messages', 'الرسائل المرتبطة')}</h2>
          <ul className="mail-center__drafts">
            {conversation.map(related => <li key={related.id}>
              <Link href={related.url}><bdi>{related.subject || t('(No subject)', '(بلا موضوع)')}</bdi></Link>
              <div><bdi>{related.sender}</bdi>{' · '}<time dateTime={related.receivedAt}>{timestamps.format(new Date(related.receivedAt))}</time></div>
            </li>)}
          </ul>
        </section>}
      </div>
    </MailCenterPage>
  );
}
