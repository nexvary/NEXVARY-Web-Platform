import { Head, router, useForm, usePage } from '@inertiajs/react';
import qrcode from 'qrcode-generator';
import { useEffect, useRef, useState, type FormEvent, type ReactNode } from 'react';
import { AdminIcon, AdminNav } from '../../components/admin/admin-nav';

type Fields = { slug: string; destination: string; type: 301 | 302; active: boolean; description: string };
type ShortLink = Fields & { id: number; visits: number; created: string; updated: string };
type Translate = (en: string, ar: string) => string;
type Modal = { kind: 'edit' | 'qr' | 'delete'; link: ShortLink };
const defaults: Fields = { slug: '', destination: '', type: 302, active: true, description: '' };
const panel = 'min-w-0 rounded-2xl border border-slate-400/35 bg-gradient-to-b from-[#1a1c22] to-[#0a0b0e] p-4 shadow-lg shadow-black/50';
const button = 'inline-flex min-h-11 items-center gap-2 rounded-lg border border-slate-400/40 bg-[#20242b] px-3 py-1.5 text-sm font-semibold text-slate-100 hover:border-sky-300 hover:bg-[#262d36] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-300 disabled:opacity-60';
const primary = button + ' border-sky-400/70 bg-sky-950 text-sky-100';
const danger = button + ' border-red-400/70 bg-red-950 text-red-100';
const input = 'mt-1 min-h-11 w-full rounded-lg border border-slate-400/45 bg-[#101216] px-3 py-2 text-slate-100 focus-visible:outline-2 focus-visible:outline-sky-300';

function Icon({ name }: { name: string }) {
  return <AdminIcon name={'redirect-' + name} className="h-6 w-6 shrink-0" />;
}

function LinkForm({ baseUrl, endpoint, link, t, done }: { baseUrl: string; endpoint: string; link?: ShortLink; t: Translate; done: () => void }) {
  const form = useForm<Fields>(link ? { slug: link.slug, destination: link.destination, type: link.type, active: link.active, description: link.description } : defaults);
  const submit = (event: FormEvent) => {
    event.preventDefault();
    const options = { preserveScroll: true, onSuccess: () => { if (!link) form.reset(); done(); } };
    if (link) form.put(endpoint + '/' + link.id, options);
    else form.post(endpoint, options);
  };
  const error = (field: keyof Fields) => form.errors[field] ? <span role="alert" className="mt-1 block text-sm text-red-300">{form.errors[field]}</span> : null;
  return <form onSubmit={submit} className="grid gap-3 sm:grid-cols-2">
    <label className="min-w-0 text-sm font-semibold">{t('Short Path', 'المسار المختصر')}
      <span dir="ltr" className="mt-1 block truncate text-xs text-sky-200">{baseUrl}</span>
      <input className={input} dir="ltr" required maxLength={64} pattern="[a-z0-9]+(?:-[a-z0-9]+)*" autoCapitalize="none" value={form.data.slug} onChange={event => form.setData('slug', event.target.value)} />
      {error('slug')}
    </label>
    <label className="min-w-0 text-sm font-semibold">{t('Destination URL', 'عنوان الوجهة')}
      <span dir="ltr" className="mt-1 block text-xs text-sky-200">HTTPS</span>
      <input className={input} dir="ltr" type="url" required maxLength={255} value={form.data.destination} onChange={event => form.setData('destination', event.target.value)} />
      {error('destination')}
    </label>
    <label className="text-sm font-semibold">{t('Redirect Type', 'نوع التحويل')}
      <select className={input} value={form.data.type} onChange={event => form.setData('type', event.target.value === '301' ? 301 : 302)}>
        <option value="302">{t('302 Temporary (recommended)', '302 مؤقت (موصى به)')}</option>
        <option value="301">{t('301 Permanent', '301 دائم')}</option>
      </select>
      {error('type')}
    </label>
    <label className="text-sm font-semibold">{t('Status', 'الحالة')}
      <select className={input} value={Number(form.data.active)} onChange={event => form.setData('active', event.target.value === '1')}>
        <option value="1">{t('Active', 'مفعّل')}</option><option value="0">{t('Disabled', 'معطّل')}</option>
      </select>
      {error('active')}
    </label>
    <label className="text-sm font-semibold sm:col-span-2">{t('Internal note (optional)', 'ملاحظة داخلية (اختيارية)')}
      <textarea className={input} rows={2} maxLength={500} value={form.data.description} onChange={event => form.setData('description', event.target.value)} />
      {error('description')}
    </label>
    <div className="flex flex-wrap items-center gap-3 sm:col-span-2">
      <button className={primary} disabled={form.processing}><Icon name={link ? 'success' : 'create'} />{link ? t('Save changes', 'حفظ التعديلات') : t('Create redirect', 'إنشاء تحويل')}</button>
      {link && <span className="text-xs text-slate-300">{t('Changing the path changes the URL printed on earlier QR codes.', 'تغيير المسار يغيّر الرابط الذي تشير إليه رموز QR السابقة.')}</span>}
    </div>
  </form>;
}

function Dialog({ title, children, close, t }: { title: string; children: ReactNode; close: () => void; t: Translate }) {
  const ref = useRef<HTMLDialogElement>(null);
  useEffect(() => {
    const dialog = ref.current;
    dialog?.showModal();
    return () => dialog?.close();
  }, []);
  return <dialog ref={ref} aria-labelledby="redirect-dialog-title" onCancel={event => { event.preventDefault(); close(); }} className={panel + ' fixed inset-0 m-auto max-h-[88dvh] w-[calc(100%-2rem)] max-w-xl overflow-auto text-white backdrop:bg-black/75'}>
    <div className="mb-4 flex items-center justify-between gap-3">
      <h2 id="redirect-dialog-title" className="text-lg font-bold">{title}</h2>
      <button type="button" className={button} onClick={close}>{t('Close', 'إغلاق')}</button>
    </div>
    {children}
  </dialog>;
}

function QrCode({ url, slug, t }: { url: string; slug: string; t: Translate }) {
  const qr = qrcode(0, 'M');
  qr.addData(url);
  qr.make();
  const svg = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(qr.createSvgTag(7, 28));
  return <div className="grid justify-items-center gap-3">
    <img src={svg} className="h-auto w-56 max-w-full rounded-lg bg-white" alt={t('QR code for the short URL', 'رمز QR للرابط المختصر')} />
    <p dir="ltr" className="max-w-full wrap-anywhere text-sky-200">{url}</p>
    <a className={button} href={svg} download={slug + '-qr.svg'}><Icon name="qr" />{t('Download SVG', 'تنزيل SVG')}</a>
  </div>;
}

export default function Redirects({ baseUrl, links }: { baseUrl: string; links: ShortLink[] }) {
  const { locale, adminPrefix } = usePage<{ locale: string; adminPrefix: string }>().props;
  const t: Translate = (en, ar) => locale === 'ar' ? ar : en;
  const endpoint = adminPrefix + '/redirects';
  const [modal, setModal] = useState<Modal | null>(null);
  const [busy, setBusy] = useState(false);
  const [feedback, setFeedback] = useState('');
  const active = links.filter(link => link.active).length;
  const stats = [
    { label: t('Total Redirects', 'إجمالي التحويلات'), value: links.length, icon: 'link' },
    { label: t('Active Redirects', 'التحويلات المفعّلة'), value: active, icon: 'enable' },
    { label: t('Disabled Redirects', 'التحويلات المعطّلة'), value: links.length - active, icon: 'disable' },
    { label: t('Total Redirect Visits', 'إجمالي زيارات التحويلات'), value: links.reduce((sum, link) => sum + link.visits, 0), icon: 'analytics' },
  ];
  const date = new Intl.DateTimeFormat(locale, { dateStyle: 'medium' });
  const copy = async (url: string) => {
    try {
      await navigator.clipboard.writeText(url);
      setFeedback(t('Short link copied.', 'تم نسخ الرابط المختصر.'));
    } catch {
      setFeedback(t('Could not copy. Select the short URL on the card.', 'تعذّر النسخ. حدّد الرابط المختصر من البطاقة.'));
    }
  };
  const change = (link: ShortLink, remove: boolean) => {
    setBusy(true);
    const options = { preserveScroll: true, onSuccess: () => {
      if (remove) setModal(null);
      setFeedback(remove ? t('Redirect deleted.', 'تم حذف التحويل.') : t('Status saved.', 'تم حفظ الحالة.'));
    }, onFinish: () => setBusy(false) };
    if (remove) router.delete(endpoint + '/' + link.id, options);
    else router.patch(endpoint + '/' + link.id + '/status', { active: !link.active }, options);
  };
  const title = t('Redirect Manager', 'إدارة الروابط المختصرة');
  return <main className="mx-auto grid max-w-6xl gap-4 bg-[#090a0c] p-3 text-slate-100 sm:p-5">
    <Head title={title} /><AdminNav active="Redirect Manager" />
    <h1 className="flex items-center gap-2 text-2xl font-black sm:text-3xl"><Icon name="link" />{title}</h1>
    <div className="grid grid-cols-2 gap-3 xl:grid-cols-4">
      {stats.map(stat => <div className={panel} key={stat.icon}>
        <div className="flex items-center gap-2"><Icon name={stat.icon} /><span className="text-sm text-slate-200">{stat.label}</span></div>
        <p className="mt-1 text-2xl font-bold text-sky-200">{stat.value.toLocaleString(locale)}</p>
      </div>)}
    </div>
    <section className={panel} aria-labelledby="create-redirect">
      <div className="mb-3 flex flex-wrap items-center justify-between gap-2"><h2 id="create-redirect" className="flex items-center gap-2 text-lg font-bold"><Icon name="create" />{t('New redirect', 'تحويل جديد')}</h2><p className="flex items-center gap-1 text-xs text-slate-200"><Icon name="security" />{t('External HTTPS destinations only', 'الوجهات الخارجية عبر HTTPS فقط')}</p></div>
      <LinkForm baseUrl={baseUrl} endpoint={endpoint} t={t} done={() => setFeedback(t('Redirect created.', 'تم إنشاء التحويل.'))} />
    </section>
    <p role="status" className={feedback ? 'text-sm font-semibold text-emerald-300' : 'sr-only'}>{feedback}</p>
    <section aria-labelledby="saved-redirects">
      <h2 id="saved-redirects" className="mb-3 text-lg font-bold">{t('Saved redirects', 'التحويلات المحفوظة')}</h2>
      {links.length === 0 && <p className="text-sm text-slate-300">{t('No managed redirects yet.', 'لا توجد تحويلات مُدارة بعد.')}</p>}
      <div className="grid gap-3 xl:grid-cols-2">
        {links.map(link => {
          const url = baseUrl + link.slug;
          return <article className={panel} key={link.id} aria-labelledby={'redirect-' + link.id}>
            <div className="mb-2 flex flex-wrap items-center justify-between gap-2">
              <h3 id={'redirect-' + link.id} dir="ltr" className="min-w-0 wrap-anywhere font-bold text-sky-200">{url}</h3>
              <span className={link.active ? 'text-sm font-semibold text-emerald-300' : 'text-sm font-semibold text-slate-300'}>{link.type} · {link.active ? t('Active', 'مفعّل') : t('Disabled', 'معطّل')}</span>
            </div>
            <p dir="ltr" className="wrap-anywhere text-sm text-slate-200">{link.destination}</p>
            {link.description && <p className="mt-1 wrap-anywhere text-sm text-slate-300">{link.description}</p>}
            <p className="my-2 text-xs text-slate-300">{t('Visits', 'الزيارات')} {link.visits} · {t('Created', 'أُنشئ')} {date.format(new Date(link.created))} · {t('Updated', 'حُدّث')} {date.format(new Date(link.updated))}</p>
            <div className="flex flex-wrap gap-2">
              <button className={button} onClick={() => void copy(url)}><Icon name="copy" />{t('Copy Link', 'نسخ الرابط')}</button>
              <a className={button} href={url} target="_blank" rel="noopener noreferrer"><Icon name="external" />{t('Open Link', 'فتح الرابط')}</a>
              <button className={button} onClick={() => setModal({ kind: 'qr', link })}><Icon name="qr" />{t('QR Code', 'رمز QR')}</button>
              <button className={button} onClick={() => setModal({ kind: 'edit', link })}><Icon name="edit" />{t('Edit', 'تعديل')}</button>
              <button className={button} disabled={busy} onClick={() => change(link, false)}><Icon name={link.active ? 'disable' : 'enable'} />{link.active ? t('Disable', 'تعطيل') : t('Enable', 'تفعيل')}</button>
              <button className={danger} onClick={() => setModal({ kind: 'delete', link })}><Icon name="delete" />{t('Delete', 'حذف')}</button>
            </div>
          </article>;
        })}
      </div>
    </section>
    {modal && <Dialog title={modal.kind === 'edit' ? t('Edit redirect', 'تعديل التحويل') : modal.kind === 'qr' ? t('QR Code', 'رمز QR') : t('Delete redirect?', 'حذف التحويل؟')} close={() => setModal(null)} t={t}>
      {modal.kind === 'edit' && <LinkForm link={modal.link} baseUrl={baseUrl} endpoint={endpoint} t={t} done={() => { setModal(null); setFeedback(t('Redirect updated.', 'تم تعديل التحويل.')); }} />}
      {modal.kind === 'qr' && <QrCode url={baseUrl + modal.link.slug} slug={modal.link.slug} t={t} />}
      {modal.kind === 'delete' && <div className="grid gap-3">
        <p>{t('This short link will stop redirecting.', 'سيتوقف هذا الرابط المختصر عن التحويل.')}</p>
        <p dir="ltr" className="wrap-anywhere text-slate-200">{baseUrl + modal.link.slug}</p>
        <button className={danger + ' justify-self-start'} disabled={busy} onClick={() => change(modal.link, true)}><Icon name="delete" />{t('Confirm deletion', 'تأكيد الحذف')}</button>
      </div>}
    </Dialog>}
  </main>;
}
