import { router } from '@inertiajs/react';
import { useState } from 'react';

type Row = {
    download?: string; source: string; target: string; created: string; verified: string;
    bytes: number; files: number; protected: boolean; eligible: boolean; status: string;
};
type Health = {
    time: string; bytes: number; temporary: number; vault: number; inodes: number;
    accountInodes: string | number | null; accountSource: string | null; limits: { account: number; limit: number };
};
export type BackupData = { unavailable: true } | {
    rows: Record<string, Row>; health: Health | null; keep: number; history: number;
    result: { action: string; bytes?: number; inodes?: number } | null; abilities: string[];
};

export default function BackupPanel({ data, arabic, prefix }: {
    data: BackupData; arabic: boolean; prefix: string;
}) {
    const [busy, setBusy] = useState(false);
    const t = (ar: string, en: string) => arabic ? ar : en;
    const locale = arabic ? 'ar' : 'en';
    const number = (value: number) => value.toLocaleString(locale);
    const size = (value: number) => value < 1024 ? number(value) + ' B' :
        (value / 1048576).toLocaleString(locale, { maximumFractionDigits: 3 }) + ' MiB';
    const date = (time: string) => <bdi>{new Date(time).toLocaleString(locale)}</bdi>;
    const failure = t('تعذرت العملية. تحقق من القفل وسلامة السجل.', 'Operation unavailable. Check the lock and registry integrity.');
    if ('unavailable' in data) return <p role="alert">{failure}</p>;
    const { health, result, rows, abilities } = data;
    const can = (action: string) => abilities.includes('backup.' + action);
    const base = prefix + '/updates/backups/';
    function run(action: string, id?: string) {
        const confirmed = action === 'cleanup';
        if (confirmed && !window.confirm(t('إعادة الفحص وحذف الأرشيفات المنتهية؟', 'Recheck and delete expired archives?'))) return;
        setBusy(true);
        router.post(base + action, { id: id ?? '', confirmed }, {
            preserveScroll: true, onFinish: () => setBusy(false),
        });
    }
    const button = 'rounded-xl border border-cyan-600/40 px-4 py-2 text-sm font-semibold text-cyan-800 dark:text-cyan-200 disabled:opacity-50 min-h-11';
    return <section dir={arabic ? 'rtl' : 'ltr'} aria-busy={busy} className="mt-6 rounded-3xl border border-slate-400/30 bg-white p-5 text-slate-900 dark:bg-slate-900 dark:text-white sm:p-7">
        <div className="flex flex-wrap items-center justify-between gap-3">
            <div><p className="text-xs font-bold tracking-widest text-cyan-700 dark:text-cyan-300">NEXVARY BACKUP MANAGER</p>
                <h2 className="mt-2 text-2xl font-bold">{t('النسخ الاحتياطية وصحة التخزين', 'Backup & Storage Health')}</h2></div>
            <button className={button} disabled={busy} onClick={() => router.reload({ only: ['backups'] })}>{t('تحديث السجل', 'Refresh history')}</button>
        </div>
        <p className="mt-3 text-sm opacity-80">{t('نسخ تفاضلية لملفات الموقع الرئيسي ومكتباته، دون قاعدة البيانات. الاسترجاع بالتتابع من الأحدث.', 'Main site code and vendor deltas only. Database excluded. Restore newest first.')}</p>
        <div className="my-5 grid gap-3 sm:grid-cols-3">
            {[[t('أرشيفات السجل', 'Registered archives'), number(Object.keys(rows).length)],
              [t('الاحتفاظ + التاريخية', 'Retention + history'), data.keep + ' + ' + data.history],
              [t('حجم الأرشيفات', 'Archive size'), size(Object.values(rows).reduce((n, r) => n + r.bytes, 0))]].map(([label, value]) =>
                <div key={label} className="rounded-2xl bg-slate-100 p-4 dark:bg-slate-800"><p className="text-sm opacity-80">{label}</p><p className="mt-1 text-2xl font-bold"><bdi dir="ltr">{value}</bdi></p></div>)}
        </div>
        <h3 className="font-bold">{t('مجلد التحديثات فقط', 'Updates directory only')}</h3>
        {health ? <div className="my-3 text-sm">
            <p><bdi dir="ltr">{number(health.inodes)} inodes</bdi> · <bdi dir="ltr">{size(health.bytes)}</bdi> · {t('مؤقت', 'Temporary')} <bdi dir="ltr">{size(health.temporary)}</bdi> · {date(health.time)}</p>
            <meter className="mt-2 w-full" aria-label={t('حصة الخزنة من المجلد', 'Vault share of directory')} value={health.vault} max={health.bytes || 1} />
            <p>{health.accountSource === 'cPanel' ? 'cPanel' : t('استهلاك الحساب المُدخل يدويًا', 'Manual account usage')} · {health.accountInodes == null ? '—' : number(Number(health.accountInodes)) + ' / ' + number(health.limits.account)}</p>
        </div> : <p className="my-3 text-sm">{t('لا يوجد قياس مجدول بعد.', 'No scheduled measurement yet.')}</p>}
        <h3 className="mt-5 font-bold">{t('سجل النسخ', 'Backup history')}</h3>
        {!Object.keys(rows).length && <p className="py-3">{t('لا توجد نسخ مسجلة.', 'No registered archives.')}</p>}
        {Object.entries(rows).reverse().map(([id, row]) => <article key={id} className="my-3 flex flex-wrap items-center justify-between gap-3 border-t border-slate-400/30 pt-4">
            <div><strong dir="ltr">{row.source} → {row.target}</strong> · <span>{row.status === 'VERIFIED' && row.eligible ? t('تم التحقق', 'Verified') : t('خارج الاحتفاظ النشط', 'Inactive')}</span>
                {row.protected && <span> · {t('محمية', 'Protected')}</span>}
                <p className="mt-1 text-sm opacity-80">{date(row.created)} · <bdi dir="ltr">{size(row.bytes)}</bdi> · {number(row.files)} {t('ملف', 'files')}</p>
                <p className="text-xs opacity-75">{t('وقت التحقق المسجل', 'Recorded verification')} · {date(row.verified)}</p></div>
            <div className="flex flex-wrap gap-2">
                {can('verify') && <button className={button} disabled={busy} onClick={() => run('verify', id)}>{t('تحقق', 'Verify')}</button>}
                {can('configure') && row.eligible && <button className={button} disabled={busy} onClick={() => run(row.protected ? 'unprotect' : 'protect', id)}>{row.protected ? t('إلغاء الحماية', 'Unprotect') : t('حماية', 'Protect')}</button>}
                {row.download && <a className={button} href={row.download}>{t('تنزيل مشفر', 'Encrypted download')}</a>}
            </div>
        </article>)}
        <div className="mt-6 flex flex-wrap items-center gap-3 border-t border-slate-400/30 pt-5">
            {can('cleanup') && <button className={button} disabled={busy} onClick={() => run('preview')}>{t('معاينة التنظيف', 'Preview cleanup')}</button>}
            {can('cleanup') && result?.action === 'preview' && !!result.inodes && <button className={button} disabled={busy} onClick={() => run('cleanup')}>{t('تنفيذ التنظيف', 'Run cleanup')}</button>}
            <p role="status">{busy ? t('جارٍ التنفيذ…', 'Working…') : result && (result.action === 'failed' ? failure :
                (result.action === 'preview' ? t('قابل للاسترداد', 'Reclaimable') : t('تمت العملية', 'Completed')) +
                (typeof result.bytes === 'number' ? ' · ' + size(result.bytes) + ' · ' + result.inodes + ' inodes' : ''))}</p>
        </div>
    </section>;
}
