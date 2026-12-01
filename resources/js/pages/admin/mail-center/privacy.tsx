import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { AdminNav } from '../../../components/admin/admin-nav';
import { MailCenterPage } from '../../../components/admin/mail-center-page';
import './mail-center.css';

type Preview = {
  from: string;
  displayName: string | null;
  replyTo: string | null;
  threadedReply: boolean;
  recipients: string[];
  cc: string[];
  bcc: string[];
  subject: string | null;
  body: string | null;
  htmlBody: string | null;
  brand: { label: string; font: string; color: string; layout: string; images: { logo?: string; seal?: string } } | null;
  signature: string | null;
  links: string[];
  imageSources: string[];
  flags: { platformReference: boolean; credentials: boolean; identifiers: boolean };
};
type Props = {
  selected: number | null;
  identities: { id: number; label: string }[];
  preview: Preview | null;
  previewUrl: string;
  queueUrl: string;
  deliveryToken: string | null;
  requeue: boolean;
  outboxUrl: string;
  attachmentInfo: { id: number; name: string; media_type: string; size: number; metadata?: CleanableMetadata | null }[];
  pngCopyToken: string | null;
  attachmentWarnings: number[];
  otherAccountReference: boolean;
  draftUrl: string;
  identitiesUrl: string;
};

type CleanableMetadata = { format: string; blocks: string[]; readable: boolean; copyUrl: string | null };

export default function MailCenterPrivacy({ selected, identities, preview, previewUrl, queueUrl, deliveryToken, requeue, outboxUrl, attachmentInfo, pngCopyToken, attachmentWarnings, otherAccountReference, draftUrl, identitiesUrl }: Props) {
  const arabic = usePage<{ locale: string }>().props.locale === 'ar';
  const t = (en: string, ar: string) => arabic ? ar : en;
  const title = t('Privacy preview', 'معاينة الخصوصية');

  return (
    <MailCenterPage>
      <Head title={title} />
      <AdminNav active="Mail Center" />
      <div className="mail-center__surface">
        <header className="mail-center__header">
          <h1><img src="/assets/mail-center/shield-checkmark.svg" width={24} height={24} alt="" />{title}</h1>
          <Link className="mail-center__button" href={draftUrl}>{t('Edit draft', 'تعديل المسودة')}</Link>
        </header>
        <section className="mail-center__panel">
          {preview ? (
            <>
              <label>
                {t('Sender identity', 'هوية المرسل')}
                <select value={selected ?? ''} onChange={event => router.get(previewUrl, { identity: event.target.value }, { preserveScroll: true })}>
                  {identities.map(identity => <option key={identity.id} value={identity.id}>{identity.label}</option>)}
                </select>
              </label>
              {preview.threadedReply && <p>{t('Delivery includes references to the original conversation.', 'يتضمّن الإرسال مراجع المحادثة الأصلية.')}</p>}
              {preview.brand && <div style={{ borderInlineStart: `4px solid ${preview.brand.color}`, padding: '0.7rem', fontFamily: preview.brand.font }}>
                <p>{t('Mailbox branding', 'الهوية البصرية لصندوق البريد')} · <bdi>{preview.brand.label}</bdi></p>
                {preview.brand.images.logo && <img src={preview.brand.images.logo} width={112} alt={t('Mailbox logo', 'شعار صندوق البريد')} />}
                {preview.brand.images.seal && <img src={preview.brand.images.seal} width={72} alt={t('Mailbox seal', 'ختم صندوق البريد')} />}
              </div>}
              <dl className="mail-center__preview">
                <dt>{t('From', 'من')}</dt><dd><bdi>{preview.displayName ? preview.displayName + ' · ' : ''}{preview.from}</bdi></dd>
                <dt>{t('Reply-To', 'عنوان الرد')}</dt><dd><bdi>{preview.replyTo ?? preview.from}</bdi></dd>
                <dt>{t('To', 'إلى')}</dt><dd><bdi>{preview.recipients.join(', ') || '—'}</bdi></dd>
                <dt>{t('CC', 'نسخة')}</dt><dd><bdi>{preview.cc.join(', ') || '—'}</bdi></dd>
                <dt>{t('BCC', 'نسخة مخفية')}</dt><dd><bdi>{preview.bcc.join(', ') || '—'}</bdi></dd>
                <dt>{t('Subject', 'الموضوع')}</dt><dd><bdi>{preview.subject ?? '—'}</bdi></dd>
                <dt>{t('Signature', 'التوقيع')}</dt><dd className="whitespace-pre-wrap" dir="auto">{preview.signature ?? '—'}</dd>
                <dt>{t('Links in the draft and signature', 'روابط المسودة والتوقيع')}</dt>
                <dd>{preview.links.length ? <ul>{preview.links.map(link => <li key={link}><bdi>{link}</bdi></li>)}</ul> : '—'}</dd>
                <dt>{t('Image sources in the draft', 'مصادر الصور في المسودة')}</dt>
                <dd>{preview.imageSources.length ? <ul>{preview.imageSources.map(link => <li key={link}><bdi>{link}</bdi></li>)}</ul> : '—'}</dd>
                <dt>{t('Message body', 'نص الرسالة')}</dt>
                <dd dir="auto">{preview.htmlBody
                  // The server reconstructs this fragment from an allowlist and omits mail links.
                  ? <div className="mail-center__formatted" dangerouslySetInnerHTML={{ __html: preview.htmlBody }} />
                  : <span className="whitespace-pre-wrap">{preview.body ?? '—'}</span>}</dd>
              </dl>
              {attachmentInfo.length > 0 && <section>
                <h3>{t('Attachment details', 'تفاصيل المرفقات')}</h3>
                <ul>{attachmentInfo.map(file => <li key={file.id}><bdi>{file.name} · {file.media_type} · {Math.ceil(file.size / 1024)} KiB</bdi>
                  {pngCopyToken && <AttachmentMetadata metadata={file.metadata} token={pngCopyToken} t={t} />}
                  {attachmentWarnings.includes(file.id) && <p role="status">{t('Review this filename for branding or sensitive information. Sensitive matches are masked in this preview.', 'راجع اسم الملف بحثًا عن العلامة التجارية أو المعلومات الحساسة. تُخفى القيم الحساسة المطابقة في هذه المعاينة.')}</p>}
                </li>)}</ul>
              </section>}
              {otherAccountReference && <p role="status">{t('The draft or signature references another linked account. Check that you intend to share this address.', 'تشير المسودة أو التوقيع إلى حساب آخر مرتبط. تأكد من أنك تقصد مشاركة هذا العنوان.')}</p>}
              {preview.flags.platformReference && <p role="status">{t('Review references to NEXVARY in the selected sender or draft.', 'راجع الإشارات إلى NEXVARY في الهوية أو المسودة.')}</p>}
              {preview.flags.credentials && <p role="status">{t('The draft or signature may contain a credential. Review it before sending.', 'قد تتضمن المسودة أو التوقيع بيانات اعتماد. راجعها قبل الإرسال.')}</p>}
              {preview.flags.identifiers && <p role="status">{t('The draft or signature may contain a personal identifier. Review it before sending.', 'قد تتضمن المسودة أو التوقيع معرّفًا شخصيًا. راجعه قبل الإرسال.')}</p>}
              {(preview.flags.credentials || preview.flags.identifiers) && <p>{t('Values matching these warnings are hidden here. Edit the draft to remove them from the message.', 'أُخفيت القيم المطابقة لهذه التنبيهات هنا. عدّل المسودة لإزالتها من الرسالة.')}</p>}
              <p>{t('This preview covers the draft and chosen identity. The mail provider adds transport and authentication headers.', 'تغطي هذه المعاينة المسودة والهوية المختارة. يضيف مزود البريد ترويسات النقل والمصادقة.')}</p>
              {requeue && <p>{t('Review and confirm this draft to queue it again.', 'راجع هذه المسودة وأكّدها لإعادتها إلى قائمة الإرسال.')}</p>}
              {selected && (deliveryToken
                ? <DeliveryForm key={deliveryToken} url={queueUrl} identity={selected} token={deliveryToken} t={t} />
                : <Link className="mail-center__button" href={outboxUrl}>{t('Check delivery in Outbox', 'تحقق من حالة الإرسال في البريد الصادر')}</Link>)}
            </>
          ) : <Link className="mail-center__button" href={identitiesUrl}>{t('Set up an active sender identity', 'أعدّ هوية إرسال نشطة')}</Link>}
        </section>
      </div>
    </MailCenterPage>
  );
}


function AttachmentMetadata({ metadata, token, t }: {
  metadata?: CleanableMetadata | null; token: string; t: (en: string, ar: string) => string;
}) {
  if (!metadata) return <p>{t('Embedded metadata review is available for PNG, JPEG, PDF and modern Office files.', 'تتوفر مراجعة البيانات الوصفية لصور PNG وJPEG وملفات PDF وOffice الحديثة.')}</p>;
  const pdf = metadata.format === 'PDF';
  const pdfLimits = t('PDF review covers document properties and document-level XMP. Modification dates, content, embedded files and other metadata may remain.',
    'تغطي مراجعة PDF خصائص المستند وبيانات XMP على مستوى المستند. قد تبقى تواريخ التعديل والمحتوى والملفات المضمّنة وبيانات أخرى.');
  if (pdf && !metadata.readable) return <p>{t('PDF inspection is unavailable for this file. Signed, encrypted and incrementally saved PDFs are kept intact.', 'تعذر فحص هذا الملف. تبقى ملفات PDF الموقّعة أو المشفّرة أو المحفوظة تراكميًا سليمة.')}</p>;
  if (!metadata.readable) return <p>{t('This attachment could not be inspected.', 'تعذر فحص هذا المرفق.')}</p>;
  if (!metadata.copyUrl) return <p>{t('No supported metadata was found.', 'لم يُعثر على بيانات وصفية مدعومة.')} {pdf && pdfLimits}</p>;

  const labels: Record<string, string> = {
    exif: 'EXIF', text: t('text', 'نص'), time: t('timestamp', 'وقت'),
    exif_xmp: 'EXIF/XMP', iptc: 'IPTC', comment: t('comments', 'تعليقات'),
    office_core: t('core properties', 'الخصائص الأساسية'), office_custom: t('custom properties', 'الخصائص المخصصة'),
    office_app: t('application properties', 'خصائص التطبيق'),
    pdf_info: t('document properties', 'خصائص المستند'), pdf_xmp: t('document-level XMP', 'بيانات XMP للمستند'),
  };
  const png = metadata.format === 'PNG';
  return <>
    <p>{t(`${metadata.format} metadata found`, `عُثر على بيانات وصفية في ${metadata.format}`)} · {metadata.blocks.map(block => labels[block]).join(', ')}</p>
    {pdf && <p>{pdfLimits}</p>}
    <form method="post" action={metadata.copyUrl}>
      <input type="hidden" name="_token" value={token} />
      <label>
        <input className="mail-center__checkbox" type="checkbox" name="confirm_clean_copy" value="1" required />
        {png ? t('Remove PNG text, EXIF and timestamps from a separate download.', 'أوافق على إزالة النص وبيانات EXIF والوقت من نسخة منفصلة للتنزيل.')
          : t('Remove the listed metadata from a separate copy.', 'أزل البيانات الوصفية المذكورة من نسخة مستقلة.')}
      </label>
      <button type="submit" className="mail-center__button">{t(`Download cleaned ${metadata.format} copy`, `نزّل نسخة ${metadata.format} المنقّاة`)}</button>
    </form>
    <p>{t('To send the cleaned copy, replace the attachment in the draft and review it again.', 'لإرسال النسخة المنقّاة، استبدل المرفق في المسودة وراجعها مجددًا.')}</p>
  </>;
}

function DeliveryForm({ url, identity, token, t }: { url: string; identity: number; token: string; t: (en: string, ar: string) => string }) {
  const form = useForm({ identity, delivery_token: token, dispatch_at: '', confirm_delivery: false });
  const sharedError = usePage<{ errors: { confirm_delivery?: string } }>().props.errors.confirm_delivery;
  const errors = Object.values({ confirm_delivery: sharedError, ...form.errors }).filter(Boolean);

  return (
    <form onSubmit={event => {
      event.preventDefault();
      form.transform(data => ({
        ...data,
        dispatch_at: data.dispatch_at ? new Date(data.dispatch_at).toISOString().slice(0, 19) + '+00:00' : null,
      }));
      form.post(url);
    }}>
      <label>{t('Schedule for (optional, local time)', 'موعد الإرسال (اختياري، بالتوقيت المحلي)')}
        <input type="datetime-local" value={form.data.dispatch_at} onChange={event => form.setData('dispatch_at', event.target.value)} />
      </label>
      <label>
        <input className="mail-center__checkbox" type="checkbox" required checked={form.data.confirm_delivery} onChange={event => form.setData('confirm_delivery', event.target.checked)} />
        {t(' I authorize delivery of this saved draft from the selected account.', ' أوافق على إرسال هذه المسودة المحفوظة من الحساب المختار.')}
      </label>
      {errors.length > 0 && <ul role="alert" className="mail-center__errors">{errors.map((error, index) => <li key={index}>{error}</li>)}</ul>}
      <div className="mail-center__actions">
        <button className="mail-center__button mail-center__button--primary" type="submit" disabled={form.processing || !form.data.confirm_delivery}>
          {form.data.dispatch_at ? t('Schedule delivery', 'جدولة الإرسال') : t('Queue delivery', 'إضافة إلى قائمة الإرسال')}
        </button>
      </div>
    </form>
  );
}
