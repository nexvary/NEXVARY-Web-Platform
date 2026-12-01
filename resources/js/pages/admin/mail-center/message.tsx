import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { AdminNav } from '../../../components/admin/admin-nav';
import { MailCenterPage } from '../../../components/admin/mail-center-page';
import './mail-center.css';

type ComposeMode = 'reply' | 'reply-all' | 'forward';
type StateAction = 'read' | 'unread' | 'star' | 'unstar' | 'archive' | 'spam' | 'trash';

type Props = {
  message: {
    subject: string;
    sender: string;
    snippet: string;
    body: string | null;
    attachments: { key: string; name: string; size: number; url: string }[];
    headers: { name: string; value: string }[];
    headerExposure: { routing: string[]; authentication: string[]; relayCount: number } | null;
    providerAvailable: boolean;
    hasAttachments: boolean;
    unread?: boolean | null;
  };
  composeActions: Partial<Record<ComposeMode, string>>;
  stateActions: Partial<Record<StateAction, string>>;
  actionResult: { status: string; message: string } | null;
  conversation: { id: number; subject: string; sender: string; receivedAt: string; url: string }[];
  inboxUrl: string;
  backToFolder?: boolean;
  readOnlyFolder?: boolean;
  imapInbox?: boolean;
  archiveNeedsInbox?: boolean;
};

export default function MailCenterMessage({ message, composeActions, stateActions, actionResult, conversation, inboxUrl, backToFolder = false, readOnlyFolder = false, imapInbox = false, archiveNeedsInbox = false }: Props) {
  const arabic = usePage<{ locale: string }>().props.locale === 'ar';
  const t = (en: string, ar: string) => arabic ? ar : en;
  const form = useForm<{ attachment_keys: string[] }>({ attachment_keys: [] });
  const state = useForm({});
  const busy = state.processing || form.processing;
  const actionLabels: Record<StateAction, string> = {
    read: t('Mark read', 'تحديد كمقروءة'), unread: t('Mark unread', 'تحديد كغير مقروءة'),
    star: t('Star', 'وضع نجمة'), unstar: t('Remove star', 'إزالة النجمة'),
    archive: t('Archive', 'أرشفة'), spam: t('Move to spam', 'نقل إلى البريد المزعج'),
    trash: t('Move to trash', 'نقل إلى المهملات'),
  };
  const error = usePage<{ errors: { compose?: string } }>().props.errors.compose;
  const name: Record<ComposeMode, string> = {
    reply: t('Reply', 'رد'),
    'reply-all': t('Reply all', 'رد على الجميع'),
    forward: t('Forward', 'إعادة توجيه'),
  };
  const subject = message.subject || t('(No subject)', '(بلا موضوع)');
  const timestamps = new Intl.DateTimeFormat(arabic ? 'ar' : 'en', { dateStyle: 'medium', timeStyle: 'short' });

  return (
    <MailCenterPage>
      <Head title={t('Read message', 'قراءة الرسالة')} />
      <AdminNav active="Mail Center" />
      <div className="mail-center__surface">
        <header className="mail-center__header">
          <h1 dir="auto">{subject}</h1>
          <Link className="mail-center__button" href={inboxUrl}>{backToFolder ? t('Back to folder', 'العودة إلى المجلد') : t('Inbox', 'البريد الوارد')}</Link>
        </header>
        <article className="mail-center__panel">
          <p>{t('From', 'من')} <bdi>{message.sender}</bdi>
            {typeof message.unread === 'boolean' && <> · {message.unread ? t('Unread', 'غير مقروءة') : t('Read', 'مقروءة')}</>}
          </p>
          {readOnlyFolder && <p>{t('IMAP folder messages are read-only.', 'رسائل مجلدات IMAP للقراءة فقط.')}</p>}
          {archiveNeedsInbox && <p>{t('In Gmail, archive is available from the Inbox label.', 'في Gmail، تتوفر الأرشفة من تصنيف البريد الوارد.')}</p>}
          {backToFolder && <p>{t('Reply and Forward are available for synchronized Inbox messages.', 'يتوفر الرد وإعادة التوجيه للرسائل المتزامنة في البريد الوارد.')}</p>}
          {imapInbox && <p>{t('Moves are unavailable for IMAP mailboxes.', 'نقل الرسائل غير متاح لصناديق بريد IMAP.')}</p>}
          {!message.providerAvailable && <p role="status">{backToFolder ? t('The provider details are unavailable.', 'تفاصيل المزود غير متاحة.') : t('The provider details are unavailable. Showing the saved summary.', 'تفاصيل المزود غير متاحة. يظهر الملخص المحفوظ.')}</p>}
          {message.providerAvailable && message.body === null && <p>{t('A readable message body is unavailable. Showing the saved summary.', 'نص الرسالة غير متاح للقراءة. يظهر الملخص المحفوظ.')}</p>}
          <div className="mail-center__message-body whitespace-pre-wrap" dir="auto">{message.body ?? message.snippet}</div>
          {(message.hasAttachments || message.attachments.length > 0) && <section>
            <h2>{t('Attachments', 'المرفقات')}</h2>
            {message.attachments.length > 0 && <ul>
              {message.attachments.map(file => <li key={file.url}>
                <a href={file.url} download><bdi>{file.name}</bdi></a>
                {' · '}{Math.ceil(file.size / 1024)} KiB
              </li>)}
            </ul>}
            <p>{t(
              'Only supported files within Mail Center limits can be downloaded. Open the original in your provider’s mailbox for other attachments.',
              'يمكن تنزيل الملفات المدعومة ضمن حدود مركز البريد فقط. افتح الرسالة الأصلية في صندوق البريد لدى المزوّد للوصول إلى المرفقات الأخرى.',
            )}</p>
          </section>}
          {Object.keys(composeActions).length > 0 && <div>
            <div className="mail-center__actions" role="group" aria-label={t('Compose from message', 'إنشاء مسودة من الرسالة')}>
              {(Object.keys(name) as ComposeMode[]).map(mode => {
                const url = composeActions[mode];
                return url && <button key={mode} type="button" className="mail-center__button" disabled={busy} onClick={() => form.post(url)}>
                  {name[mode]}
                </button>;
              })}
            </div>
            {composeActions.forward && message.attachments.length > 0 && <label>
              <input className="mail-center__checkbox" type="checkbox" disabled={busy} checked={form.data.attachment_keys.length > 0} onChange={event => form.setData('attachment_keys', event.target.checked ? message.attachments.map(file => file.key) : [])} />
              {' '}{t('Include the listed attachments when forwarding', 'أدرج المرفقات المعروضة عند إعادة التوجيه')}
            </label>}
            {error && <p role="alert" className="mail-center__errors">{error}</p>}
          </div>}
          {Object.keys(stateActions).length > 0 && <div className="mail-center__actions" role="group" aria-label={t('Manage message', 'إدارة الرسالة')}>
            {(Object.keys(actionLabels) as StateAction[]).map(action => {
              const url = stateActions[action];
              return url && <button key={action} type="button" className="mail-center__button" disabled={busy} onClick={() => {
                if (action === 'spam' && !window.confirm(t('Move this message to spam?', 'هل تريد نقل هذه الرسالة إلى البريد المزعج؟'))) return;
                if (action === 'trash' && !window.confirm(t('Move this message to trash?', 'هل تريد نقل هذه الرسالة إلى المهملات؟'))) return;
                state.post(url, { preserveScroll: true });
              }}>{actionLabels[action]}</button>;
            })}
          </div>}
          {actionResult && <p role={actionResult.status === 'succeeded' ? 'status' : 'alert'}>{actionResult.message}</p>}
          <details>
            <summary>{t('Provider message headers', 'ترويسات الرسالة من المزود')}</summary>
            {message.headerExposure && <section aria-label={t('Header privacy summary', 'ملخص خصوصية الترويسات')}>
              <p>{t('Routing headers can disclose relays, the envelope sender and IP addresses. This summary describes only the headers supplied by the mailbox. Authentication headers report what their writers claim and require separate verification.', 'قد تكشف ترويسات التوجيه خوادم الترحيل وعنوان مرسل المغلّف وعناوين IP. يصف هذا الملخص الترويسات التي أتاحها الصندوق فقط. تعرض ترويسات المصادقة ما سجّله منشئوها وتتطلب تحققًا مستقلًا.')}</p>
              <dl className="mail-center__preview">
                <dt>{t('Routing headers present', 'ترويسات التوجيه الموجودة')}</dt><dd><bdi>{message.headerExposure.routing.join(', ') || '—'}</bdi></dd>
                <dt>{t('Received headers supplied', 'عدد ترويسات Received المتاحة')}</dt><dd>{message.headerExposure.relayCount}</dd>
                <dt>{t('Authentication headers present', 'ترويسات المصادقة الموجودة')}</dt><dd><bdi>{message.headerExposure.authentication.join(', ') || '—'}</bdi></dd>
              </dl>
            </section>}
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
