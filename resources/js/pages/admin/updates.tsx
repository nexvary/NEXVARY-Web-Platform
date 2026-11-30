import { Head, router } from '@inertiajs/react';

import { useEffect, useState } from 'react';
import { usePage } from '@inertiajs/react';
import { AdminIcon, AdminNav } from '../../components/admin/admin-nav';
import { NxCard } from '../../components/ui/nx-card';

type Status = { current_version: string; channel: string; configured: boolean; manifest_url: string; can_install: boolean; can_rollback: boolean; admin_prefix: string; locale: string };
type Checked = { available_version: string; update_available: boolean; notes: string | null; sha256?: string } | null;
type Result = { installed_version: string; rolled_back?: boolean; backup_id?: string } | null;
type History = { action: string; outcome: string; at: string; version: string | null };
type Props = { status: Status; checked: Checked; result: Result; error: string | null; operation?: string; history?: History[] };

const progress = new Set(['queued', 'checking', 'verifying', 'backing_up', 'migrating', 'verifying_health']);
const phases: Record<string, [string, string]> = {
  queued: ['في قائمة الانتظار', 'Queued'],
  checking: ['جارٍ التحقق من القناة', 'Checking channel'],
  verifying: ['جارٍ تنزيل الحزمة والتحقق منها', 'Downloading and verifying package'],
  backing_up: ['جارٍ أخذ نسخة من SQLite', 'Backing up SQLite'],
  migrating: ['جارٍ ترحيل قاعدة البيانات', 'Applying database migrations'],
  verifying_health: ['جارٍ فحص الإصدار', 'Checking release health'],
  success: ['اكتملت العملية', 'Operation complete'],
  failed: ['تعذرت العملية', 'Operation failed'],
  recovered: ['استُعيد الإصدار العامل بعد فشل التحديث', 'Recovered the running release after update failure'],
  interrupted: ['توقفت العملية قبل التثبيت', 'Operation interrupted before activation'],
};
const actions: Record<string, [string, string]> = {
  check: ['فحص', 'Check'], install: ['تثبيت', 'Install'], rollback: ['تراجع', 'Rollback'], backup: ['نسخ احتياطي', 'Backup'],
};

export default function Updates({ status, checked, result, error, operation, history = [] }: Props) {
  const arabic = usePage<{ locale: string }>().props.locale === 'ar';
  const [busy, setBusy] = useState<string | null>(null);
  const standalone = status.channel === 'mail-update-channel';
  const processing = operation !== undefined && progress.has(operation);
  useEffect(() => {
    if (!processing) return;
    const timer = window.setInterval(() => router.get(window.location.href, {}, {
      only: ['status', 'checked', 'error', 'operation', 'history'],
      preserveState: true,
      preserveScroll: true,
      replace: true,
      // A synchronous Inertia visit follows the location response when the asset version changes.
      onHttpException: response => response.status === 503 ? false : undefined,
    }), 3500);
    return () => window.clearInterval(timer);
  }, [processing]);
  const t = (ar: string, en: string) => arabic ? ar : en;
  const run = (action: string) => {
    const confirm = standalone
      ? t('قد يتوقف مركز البريد قليلًا أثناء العملية. هل تريد المتابعة؟', 'Mail Center may briefly be unavailable. Continue?')
      : t('سيتم تفعيل الصيانة مؤقتًا. هل تريد المتابعة؟', 'The site will briefly enter maintenance. Continue?');
    if (action !== 'check' && !window.confirm(confirm)) return;
    setBusy(action);
    const data = standalone && action === 'install' ? { version: checked?.available_version ?? '', sha256: checked?.sha256 ?? '' }
      : standalone && action === 'rollback' ? { version: status.current_version } : {};
    router.post(`${status.admin_prefix}/updates/${action}`, data, { preserveScroll: true, onFinish: () => setBusy(null) });
  };
  const button = 'min-h-11 rounded-xl border border-cyan-300/30 bg-cyan-300/10 px-5 py-2 font-semibold text-cyan-100 disabled:opacity-40';
  return <><Head title={standalone ? t('تحديثات مركز البريد', 'Mail Center updates') : t('تحديثات الموقع', 'Website updates')} /><main dir={arabic ? 'rtl' : 'ltr'} className="min-h-screen bg-slate-950 px-4 py-7 text-white sm:px-8"><div className="mx-auto max-w-5xl">
    <AdminNav active="Updates" />
    <div className="mb-6 flex flex-wrap items-center justify-between gap-4"><div><h1 className="flex items-center gap-3 text-3xl font-black"><AdminIcon name="deployments" />{t('تحديثات NEXVARY', 'NEXVARY updates')}</h1><p className="mt-3 text-slate-400">{standalone ? t('تحقق من إصدارات مركز البريد الموقّعة وثبّتها.', 'Check for and install signed Mail Center releases.') : t('ثبّت الإصلاحات المعتمدة من GitHub من هنا، دون رفع ملفات يدويًا.', 'Install approved GitHub releases here, without uploading files manually.')}</p></div></div>
    <div className="grid gap-5 sm:grid-cols-2"><NxCard><h2 className="font-bold">{t('الإصدار المثبّت', 'Installed version')}</h2><p className="mt-3 text-2xl" dir="ltr">{status.current_version}</p><p className="mt-2 text-sm text-slate-400">{status.manifest_url}</p></NxCard><NxCard><h2 className="flex items-center gap-2 font-bold"><AdminIcon name="verified" />{t('حماية التحديث', 'Update protection')}</h2><p className="mt-3 text-sm leading-7 text-slate-300">{standalone ? t('تتحقق خدمة التحديث من التوقيع وتحفظ نسخة SQLite قبل التثبيت.', 'The update service checks the signature and backs up SQLite before installation.') : t('فحص الملفات، نسخة احتياطية، ثم اختبار التشغيل. تُستعاد النسخة السابقة عند فشل الاختبار. تبقى بيانات الموقع وملفاتك محفوظة.', 'File verification, backup and application health check. A failed health check restores the previous release. Site data and uploads are preserved.')}</p></NxCard></div>
    <NxCard className="mt-5"><div className="flex flex-wrap gap-3"><button className={button} disabled={!!busy || processing || !status.configured} onClick={() => run('check')}><AdminIcon name="updates" /> {busy === 'check' ? t('جارٍ الفحص…', 'Checking…') : t('البحث عن تحديث', 'Check for updates')}</button><button className={button} disabled={!!busy || processing || !status.can_install || !status.can_rollback} onClick={() => run('rollback')}><AdminIcon name="updates" /> {t('الرجوع للإصدار السابق', 'Restore previous release')}</button>{standalone && <button className={button} disabled={!!busy || processing || !status.can_install} onClick={() => run('backup')}>{t('نسخ احتياطي لـSQLite', 'Back up SQLite')}</button>}</div>
      {!standalone && !status.can_install && <p className="mt-4 text-amber-200">{t('يلزم إعداد PHP CLI في الاستضافة مرة واحدة قبل التثبيت.', 'One-time hosting setup must enable PHP CLI before installation.')}</p>}
      <div aria-live="polite" role="status">
        {operation && phases[operation] && <p className="mt-4 text-cyan-200">{t(...phases[operation])}</p>}
        {busy && <p className="mt-4 text-cyan-200">{t('جارٍ التنفيذ. اترك هذه الصفحة مفتوحة حتى ظهور النتيجة.', 'Working. Keep this page open until the result appears.')}</p>}
        {error && <div role="alert" className="mt-5 rounded-xl bg-rose-950 p-4"><p>{t('لم تكتمل العملية.', 'The operation did not complete.')}</p><p className="mt-2 text-sm" dir="ltr">{error}</p></div>}
        {result && <p className="mt-5 rounded-xl bg-emerald-950 p-4">{result.rolled_back ? t('تم الرجوع إلى الإصدار السابق:', 'Restored previous release:') : t('تم تثبيت الإصدار بنجاح:', 'Release installed successfully:')} <b dir="ltr">{result.installed_version}</b></p>}
        {checked && <div className="mt-5 rounded-xl border border-white/15 p-5"><h2 className="text-xl font-bold">{checked.update_available ? t('يتوفر تحديث', 'Update available') : t('أنت تستخدم أحدث إصدار', 'You are up to date')} <span dir="ltr">{checked.available_version}</span></h2>{checked.notes && <p className="mt-3 whitespace-pre-wrap text-slate-300">{checked.notes}</p>}{checked.update_available && <button className={`${button} mt-5`} disabled={!!busy || processing || !status.can_install} onClick={() => run('install')}>{t('تثبيت التحديث', 'Install update')}</button>}</div>}
      </div><p className="mt-5 text-sm leading-7 text-slate-400">{t('التحديث يثبت إصلاحًا منشورًا ومختبرًا. لا يشخّص الأخطاء الجديدة تلقائيًا. التثبيت والاستعادة متاحان للمالك بعد تأكيد كلمة المرور.', 'Updates install published, tested fixes. They do not diagnose new problems automatically. Installation and recovery require owner access and password confirmation.')}</p>
    </NxCard>
    {standalone && history.length > 0 && <NxCard className="mt-5">
      <h2 className="font-bold">{t('سجل عمليات التحديث', 'Update history')}</h2>
      <ul className="mt-3 space-y-2">{history.map((record, index) => <li key={index} className="border-b border-white/10 py-2">
        {actions[record.action] && t(...actions[record.action])} · {phases[record.outcome] && t(...phases[record.outcome])}
        {' '}<bdi>{record.version}</bdi>{' '}<time dateTime={record.at}>{new Date(record.at).toLocaleString(arabic ? 'ar' : 'en')}</time>
      </li>)}</ul>
    </NxCard>}
  </div></main></>;
}
