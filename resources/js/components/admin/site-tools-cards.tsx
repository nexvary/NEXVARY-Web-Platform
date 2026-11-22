import { usePage } from '@inertiajs/react';
import { AdminIcon } from './admin-nav';

const baseTools = [
  ['seo-intelligence', 'overview', 'تدقيق SEO', 'SEO Intelligence', 'جودة الصفحات والفهرسة والبيانات المنظمة', 'Page quality, indexability and structured data'],
  ['security-center', 'security', 'مركز الأمان', 'Security Center', 'الإعدادات وسلامة ملفات المصدر', 'Configuration and source file integrity'],
  ['visitor-analytics', 'audit', 'الزيارات والتنبيهات', 'Traffic & alerts', 'إحصاءات الزيارات وسياسات الوصول', 'Visitor analytics and access policies'],
  ['integrations', 'connections', 'ربط الخدمات', 'Integrations', 'Google وPageSpeed وCloudflare', 'Google, PageSpeed and Cloudflare'],
  ['site-assessment', 'safescan', 'فحص الموقع', 'Site assessment', 'فحوص النطاق والاعتماديات البرمجية', 'Domain and dependency assessments'],
  ['structured-data', 'structured', 'البيانات المنظمة', 'Structured data', 'محتوى واضح لمحركات البحث', 'Truthful search engine metadata'],
  ['system-health', 'settings', 'حالة النظام', 'System health', 'متطلبات التشغيل والمهام المجدولة', 'Runtime requirements and scheduled workers'],
] as const;

const siteosTools = [
  ['branding', 'content', 'هوية الشركة والمحتوى', 'Brand & content', 'بيانات الشركة والصفحات والترجمات', 'Company identity, pages and translations'],
  ['siteos-updates', 'deployments', 'تحديثات البرنامج', 'Software updates', 'تحقق من الإصدارات الجديدة وثبّتها', 'Check and install verified releases'],
  ['license', 'verified', 'الترخيص', 'License', 'نوع الترخيص وصلاحية التحديثات', 'License status and update entitlement'],
] as const;

export function SiteToolsCards() {
  const { locale, adminPrefix, canManageSiteTools, brand } = usePage<{
    locale?: string;
    adminPrefix?: string;
    canManageSiteTools?: boolean;
    brand?: { enabled?: boolean };
  }>().props;
  if (!canManageSiteTools) return null;
  const ar = locale === 'ar';
  const prefix = adminPrefix ?? '/secure-control';
  const tools = brand?.enabled ? [...baseTools, ...siteosTools] : baseTools;
  return <section className="mt-7" aria-labelledby="site-tools-heading">
    <div className="mb-4 flex items-center gap-3"><AdminIcon name="connections" /><div><h2 id="site-tools-heading" className="text-xl font-bold text-white">{ar ? 'أدوات إدارة الموقع' : 'Site management tools'}</h2><p className="mt-1 text-sm text-slate-300">{ar ? 'وصول سريع إلى الفحوص والإعدادات والنتائج' : 'Quick access to assessments, settings and results'}</p></div></div>
    <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
      {tools.map(([path, icon, arabic, english, arabicHelp, englishHelp]) => <a key={path} href={`${prefix}/${path}?lang=${ar ? 'ar' : 'en'}`} className="nx-tool-card group flex min-h-36 items-start gap-4 rounded-2xl border border-slate-600 bg-gradient-to-br from-slate-800/70 to-slate-950 p-5 text-white shadow-lg transition hover:border-sky-300 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-sky-300">
        <span className="rounded-xl border border-slate-600 bg-slate-900 p-3"><AdminIcon name={icon} /></span><span className="min-w-0"><strong className="block text-base">{ar ? arabic : english}</strong><span className="mt-2 block text-sm leading-6 text-slate-300">{ar ? arabicHelp : englishHelp}</span><span className="mt-3 block text-xs font-semibold text-sky-200">{ar ? 'فتح الأداة' : 'Open workspace'}</span></span>
      </a>)}
    </div>
  </section>;
}
