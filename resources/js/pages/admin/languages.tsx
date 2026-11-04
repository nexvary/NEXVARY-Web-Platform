import { Head, router, usePage } from '@inertiajs/react';
import { AdminIcon, AdminNav } from '../../components/admin/admin-nav';
import { NxCard } from '../../components/ui/nx-card';
import { useState } from 'react';

type Language = { locale: string; label: string; is_rtl: boolean; is_enabled: boolean; completion_percent: number; is_ready: boolean; is_required: boolean };

function LanguageRow({ language, ar, prefix }: { language: Language; ar: boolean; prefix: string }) {
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');
  const t = (en: string, arabic: string) => ar ? arabic : en;
  const toggle = () => {
    setBusy(true); setError('');
    router.post(`${prefix}/languages/${language.locale}`, { is_enabled: !language.is_enabled }, {
      preserveScroll: true, onFinish: () => setBusy(false), onError: errors => setError(errors.is_enabled ?? t('Could not save the language setting.', 'تعذر حفظ إعداد اللغة.')),
    });
  };
  return <div className="grid gap-4 border-b border-white/10 p-5 sm:grid-cols-[1fr_auto] sm:items-center">
    <div><div className="flex flex-wrap items-center gap-3"><strong lang={language.locale}>{language.label}</strong><span className="rounded-full border border-cyan-300/30 px-2 py-1 text-xs text-cyan-200">{language.locale.toUpperCase()}</span><span className="text-xs text-slate-300">{language.is_rtl ? 'RTL' : 'LTR'}</span></div>
      <p className="mt-2 text-sm text-slate-300">{t('Public translation catalog', 'ملف ترجمة الموقع العام')}: {language.completion_percent}% · {language.is_ready ? t('Ready', 'جاهز') : t('Incomplete', 'غير مكتمل')}</p>
      {error && <p className="mt-2 text-sm text-rose-200" role="alert">{error}</p>}
    </div>
    <button type="button" onClick={toggle} disabled={busy || language.is_required || !language.is_ready} aria-pressed={language.is_enabled} aria-label={`${t('Enable', 'تفعيل')} ${language.label}`} className={`min-h-11 rounded-xl border px-4 text-sm font-semibold disabled:opacity-60 ${language.is_enabled ? 'border-emerald-300/40 bg-emerald-300/10 text-emerald-200' : 'border-white/20 bg-white/5 text-slate-200'}`}>{busy ? t('Saving…', 'جارٍ الحفظ…') : language.is_required ? t('Core language', 'لغة أساسية') : language.is_enabled ? t('Enabled', 'مفعلة') : t('Disabled', 'معطلة')}</button>
  </div>;
}

export default function Languages({ languages }: { languages: Language[] }) {
  const { locale, adminPrefix } = usePage<{ locale: string; adminPrefix: string }>().props;
  const ar = locale === 'ar';
  const title = ar ? 'إدارة اللغات' : 'Language management';
  return <><Head title={title} /><main className="min-h-screen px-4 py-7 text-white sm:px-8"><div className="mx-auto max-w-5xl"><AdminNav active="Languages" /><div className="mb-6 flex items-center gap-3"><AdminIcon name="languages" /><div><h1 className="text-3xl font-black">{title}</h1><p className="mt-2 text-sm leading-6 text-slate-300">{ar ? 'تُحسب الجاهزية من ملفات الترجمة المنشورة. يتحكم التفعيل في قائمة اللغة وروابط الفهرسة. تبقى العربية والإنجليزية متاحتين للحفاظ على الروابط الحالية.' : 'Readiness is calculated from shipped translation files. Enabling a language updates the public picker and indexing links. English and Arabic remain available to preserve existing URLs.'}</p></div></div><NxCard className="p-0">{languages.map(language => <LanguageRow key={language.locale} language={language} ar={ar} prefix={adminPrefix} />)}</NxCard></div></main></>;
}
