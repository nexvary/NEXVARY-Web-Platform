import { Head, Link, useForm, usePage } from '@inertiajs/react';

import { AdminIcon, AdminNav } from '../../components/admin/admin-nav';
import { NxCard } from '../../components/ui/nx-card';

type Settings = Record<string, string>;

function WebsiteSettings({ settings }: { settings: Settings }) {
  const form = useForm({
    website_url: settings['site.url'] ?? 'https://nexvary.com/',
    contact_email: settings['contact.email'] ?? 'info@nexvary.com',
    facebook: settings['social.facebook'] ?? '',
    youtube: settings['social.youtube'] ?? '',
    x: settings['social.x'] ?? '',
    seo_title: settings['seo.default_title'] ?? 'NEXVARY',
    seo_description: settings['seo.default_description'] ?? '',
    index_public_pages: (settings['seo.index_public_pages'] ?? '1') === '1',
  });
  const submit = () => form.post('/secure-control/settings', { preserveScroll: true });
  return <><Head title="Site Settings & SEO" /><main className="min-h-screen bg-slate-950 px-4 py-7 text-white sm:px-8"><div className="mx-auto max-w-6xl"><AdminNav active="Settings" /><div className="mb-6 flex items-center gap-3"><AdminIcon name="settings" /><div><h1 className="text-3xl font-black">Settings & SEO</h1><p className="text-sm text-slate-400">Site identity, official channels and search visibility defaults.</p></div></div><div className="grid gap-5 lg:grid-cols-2"><NxCard><h2 className="text-lg font-black">Identity & channels</h2>{[['Website URL','website_url','url'],['Contact email','contact_email','email'],['Facebook','facebook','url'],['YouTube','youtube','url'],['X','x','url']].map(([label,key,type])=><label key={key} className="mt-4 block text-sm"><span className="text-slate-300">{label}</span><input type={type} value={String(form.data[key as keyof typeof form.data])} onChange={(e)=>form.setData(key as keyof typeof form.data,e.target.value as never)} className="mt-2 min-h-11 w-full rounded-xl border border-white/10 bg-slate-900 px-3"/></label>)}</NxCard><NxCard><div className="flex items-center gap-2 text-cyan-300"><AdminIcon name="safescan" /><h2 className="text-lg font-black text-white">SEO defaults</h2></div><label className="mt-4 block text-sm"><span>Default title</span><input value={form.data.seo_title} onChange={(e)=>form.setData('seo_title',e.target.value)} className="mt-2 min-h-11 w-full rounded-xl border border-white/10 bg-slate-900 px-3"/></label><label className="mt-4 block text-sm"><span>Default description</span><textarea value={form.data.seo_description} onChange={(e)=>form.setData('seo_description',e.target.value)} className="mt-2 min-h-28 w-full rounded-xl border border-white/10 bg-slate-900 p-3"/></label><label className="mt-4 flex min-h-11 items-center justify-between gap-4"><span>Index public pages</span><input type="checkbox" checked={form.data.index_public_pages} onChange={(e)=>form.setData('index_public_pages',e.target.checked)}/></label><p className="mt-3 text-xs leading-6 text-slate-500">Private administration remains noindex/no-store regardless of this public setting.</p></NxCard></div><button type="button" onClick={submit} disabled={form.processing} className="mt-5 min-h-11 rounded-xl border border-cyan-300/20 bg-cyan-300/10 px-5 font-semibold text-cyan-100 disabled:opacity-50">Save settings</button></div></main></>;
}

type Server = {
  host: { captured_at?: number; cpu_percent?: number; ram_percent?: number; disk_percent?: number; uptime_seconds?: number; nginx?: string; scheduler?: string; ssl_expires?: string; renewal?: string };
  runtime: string; php: string; sqlite: boolean; version: string; scheduler_at: string | null;
  scheduler_recent: boolean; backup_at: string | null; last_operation: { action: string; outcome: string; at: string } | null;
};

function ServerSettings({ server }: { server: Server }) {
  const page = usePage<{ locale: string; adminPrefix: string }>();
  const ar = page.props.locale === 'ar';
  const t = (en: string, arabic: string) => ar ? arabic : en;
  const unknown = t('Unavailable', 'غير متاح');
  const number = new Intl.NumberFormat(ar ? 'ar' : 'en');
  const date = new Intl.DateTimeFormat(ar ? 'ar' : 'en', { dateStyle: 'medium', timeStyle: 'short' });
  const time = (value?: string | null) => value ? date.format(new Date(value)) : unknown;
  const percent = (value?: number) => value === undefined ? unknown : new Intl.NumberFormat(ar ? 'ar' : 'en', { style: 'percent', maximumFractionDigits: 1 }).format(value / 100);
  const unitStatus = (state?: string) => state === 'active' ? t('Active', 'نشطة') : state === 'inactive' ? t('Inactive', 'متوقفة') : state === 'failed' ? t('Failed', 'تعطلت') : unknown;
  const rows = [
    [t('CPU usage', 'استخدام المعالج'), percent(server.host.cpu_percent)],
    [t('RAM usage', 'استخدام الذاكرة'), percent(server.host.ram_percent)],
    [t('Disk usage', 'استخدام القرص'), percent(server.host.disk_percent)],
    [t('Server uptime', 'مدة تشغيل الخادم'), server.host.uptime_seconds === undefined ? unknown : t(`${number.format(Math.floor(server.host.uptime_seconds / 60))} min`, `${number.format(Math.floor(server.host.uptime_seconds / 60))} دقيقة`)],
    ['Nginx', unitStatus(server.host.nginx)],
    ['PHP-FPM', server.runtime === 'fpm-fcgi' ? server.php : unknown],
    ['SQLite', server.sqlite ? t('Connected', 'متصلة') : t('Connection failed', 'تعذر الاتصال')],
    [t('Scheduler timer', 'مؤقت المجدول'), unitStatus(server.host.scheduler)],
    [t('Last scheduler run', 'آخر تشغيل للمجدول'), server.scheduler_recent ? time(server.scheduler_at) : server.scheduler_at ? t('Delayed', 'متأخر') : unknown],
    [t('TLS certificate expires', 'انتهاء شهادة TLS'), time(server.host.ssl_expires)],
    [t('Certificate renewal timer', 'مؤقت تجديد الشهادة'), unitStatus(server.host.renewal)],
    [t('Application version', 'إصدار التطبيق'), server.version],
    [t('Last verified SQLite backup', 'آخر نسخة SQLite اجتازت التحقق'), time(server.backup_at)],
    [t('Last update operation', 'آخر عملية تحديث'), time(server.last_operation?.at)],
  ];
  return <><Head title={t('Server Management', 'إدارة الخادم')} />
    <main className="min-h-screen px-4 py-7 text-white sm:px-8">
      <div className="mx-auto max-w-5xl">
        <AdminNav active="Settings" />
        <h1 className="mb-6 flex items-center gap-3 text-3xl font-black"><AdminIcon name="settings" />{t('Server Management', 'إدارة الخادم')}</h1>
        <NxCard><dl className="grid gap-4 sm:grid-cols-2">
          {rows.map(([label, value]) => <div key={label} className="border-b border-white/10 pb-3">
            <dt className="text-sm text-slate-300">{label}</dt><dd className="mt-1"><bdi>{value}</bdi></dd>
          </div>)}
        </dl>
        <Link className="mt-4 inline-block text-cyan-200 underline" href={`${page.props.adminPrefix}/updates`}>{t('Update history & backup', 'سجل التحديث والنسخ الاحتياطي')}</Link></NxCard>
      </div>
    </main></>;
}

export default function Settings({ settings, server }: { settings?: Settings; server?: Server }) {
  return server ? <ServerSettings server={server} /> : <WebsiteSettings settings={settings ?? {}} />;
}
