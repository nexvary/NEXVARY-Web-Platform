import { Head, router } from '@inertiajs/react';

import { useState } from 'react';
import { usePage } from '@inertiajs/react';
import { AdminIcon, AdminNav } from '../../components/admin/admin-nav';
import { NxCard } from '../../components/ui/nx-card';

import BackupPanel, { type BackupData } from './backup-panel';

type Status = { current_version: string; channel: string; configured: boolean; manifest_url: string; can_install: boolean; can_rollback: boolean; admin_prefix: string; locale: string };
type Checked = { bytes: number | null; available_version: string; update_available: boolean; notes: string | null } | null;
type Result = { installed_version: string; rolled_back?: boolean; backup_id?: string } | null;
type Props = { backups: BackupData | null; status: Status; checked: Checked; result: Result; error: string | null };

export default function Updates({ backups, status, checked, result, error }: Props) {
  const arabic = usePage<{ locale: string }>().props.locale === 'ar';
  const [busy, setBusy] = useState<string | null>(null);
  const t = (ar: string, en: string) => arabic ? ar : en;
  const run = (action: string) => {
    if (action !== 'check' && !window.confirm(t('سيتم تفعيل الصيانة مؤقتًا. هل تريد المتابعة؟', 'The site will briefly enter maintenance. Continue?'))) return;
    setBusy(action);
    router.post(`${status.admin_prefix}/updates/${action}`, {}, { preserveScroll: true, onFinish: () => setBusy(null) });
  };
  const button = 'min-h-11 rounded-xl border border-cyan-300/30 bg-cyan-300/10 px-5 py-2 font-semibold text-cyan-100 disabled:opacity-40';
  return <><Head title={t('تحديثات الموقع', 'Website updates')} /><main dir={arabic ? 'rtl' : 'ltr'} className="min-h-screen bg-slate-950 px-4 py-7 text-white sm:px-8"><div className="mx-auto max-w-5xl">
    <AdminNav active="Updates" />
    <div className="mb-6 flex flex-wrap items-center justify-between gap-4"><div><h1 className="flex items-center gap-3 text-3xl font-black"><AdminIcon name="deployments" />{t('تحديثات NEXVARY', 'NEXVARY updates')}</h1><p className="mt-3 text-slate-400">{t('ثبّت الإصلاحات المعتمدة من GitHub من هنا، دون رفع ملفات يدويًا.', 'Install approved GitHub releases here, without uploading files manually.')}</p></div></div>
    <div className="grid gap-5 sm:grid-cols-2"><NxCard><h2 className="font-bold">{t('الإصدار المثبّت', 'Installed version')}</h2><p className="mt-3 text-2xl" dir="ltr">{status.current_version}</p><p className="mt-2 text-sm text-slate-400">{status.manifest_url}</p></NxCard><NxCard><h2 className="flex items-center gap-2 font-bold"><AdminIcon name="verified" />{t('حماية التحديث', 'Update protection')}</h2><p className="mt-3 text-sm leading-7 text-slate-300">{t('فحص الملفات، نسخة احتياطية، ثم اختبار التشغيل. تُستعاد النسخة السابقة عند فشل الاختبار. تبقى بيانات الموقع وملفاتك محفوظة.', 'File verification, backup and application health check. A failed health check restores the previous release. Site data and uploads are preserved.')}</p></NxCard></div>
    <NxCard className="mt-5"><div className="flex flex-wrap gap-3"><button className={button} disabled={!!busy || !status.configured} onClick={() => run('check')}><AdminIcon name="updates" /> {busy === 'check' ? t('جارٍ الفحص…', 'Checking…') : t('البحث عن تحديث', 'Check for updates')}</button><button className={button} disabled={!!busy || !status.can_install || !status.can_rollback} onClick={() => run('rollback')}><AdminIcon name="updates" /> {t('الرجوع للإصدار السابق', 'Restore previous release')}</button></div>
      {!status.can_install && <p className="mt-4 text-amber-200">{t('يلزم إعداد PHP CLI في الاستضافة مرة واحدة قبل التثبيت.', 'One-time hosting setup must enable PHP CLI before installation.')}</p>}
      <div aria-live="polite" role="status">
        {busy && <p className="mt-4 text-cyan-200">{t('جارٍ التنفيذ. اترك هذه الصفحة مفتوحة حتى ظهور النتيجة.', 'Working. Keep this page open until the result appears.')}</p>}
        {error && <div role="alert" className="mt-5 rounded-xl bg-rose-950 p-4"><p>{t('لم تكتمل العملية.', 'The operation did not complete.')}</p><p className="mt-2 text-sm" dir="ltr">{error}</p></div>}
        {result && <p className="mt-5 rounded-xl bg-emerald-950 p-4">{result.rolled_back ? t('تم الرجوع إلى الإصدار السابق:', 'Restored previous release:') : t('تم تثبيت الإصدار بنجاح:', 'Release installed successfully:')} <b dir="ltr">{result.installed_version}</b></p>}
        {checked && <div className="mt-5 rounded-xl border border-white/15 p-5"><h2 className="text-xl font-bold">{checked.update_available ? t('يتوفر تحديث', 'Update available') : t('أنت تستخدم أحدث إصدار', 'You are up to date')} <span dir="ltr">{checked.available_version}</span></h2><p>{t('تم التحقق من بيانات الإصدار. تُفحص بصمة الحزمة عند التنزيل.', 'Release metadata checked. The package checksum is verified on download.')}</p>{checked.bytes && <p dir="ltr">{checked.bytes.toLocaleString()} B</p>}{checked.notes && <p className="mt-3 whitespace-pre-wrap text-slate-300">{checked.notes}</p>}{checked.update_available && <button className={`${button} mt-5`} disabled={!!busy || !status.can_install} onClick={() => run('install')}>{t('تثبيت التحديث', 'Install update')}</button>}</div>}
      </div><p className="mt-5 text-sm leading-7 text-slate-400">{t('التحديث يثبت إصلاحًا منشورًا ومختبرًا. لا يشخّص الأخطاء الجديدة تلقائيًا. التثبيت والاستعادة متاحان للمالك بعد تأكيد كلمة المرور.', 'Updates install published, tested fixes. They do not diagnose new problems automatically. Installation and recovery require owner access and password confirmation.')}</p>
    </NxCard>
    {backups && <a className={button + ' mt-5 inline-flex items-center'} href={status.admin_prefix + '/backups'}>{t('النسخ الكاملة والاسترجاع', 'Full backups and recovery')}</a>}
    {backups && <BackupPanel data={backups} arabic={arabic} prefix={status.admin_prefix} />}
  </div></main></>;
}
