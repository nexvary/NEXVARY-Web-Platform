import { useBrand } from '../brand';
import { Link, router, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState, type ReactNode } from 'react';

const groups = [
  { en: 'Operations', ar: 'العمليات', items: [['Overview', 'نظرة عامة', '', 'overview'], ['Command', 'مركز القيادة', 'security-command', 'command'], ['Audit', 'سجل التدقيق', 'audit', 'audit']] },
  { en: 'Publishing', ar: 'المحتوى والنشر', items: [['Content', 'المحتوى', 'content', 'content'], ['Our Work', 'أعمالنا', 'our-work', 'work'], ['Deployments', 'عمليات النشر', 'deployments', 'deployments'], ['Languages', 'اللغات', 'languages', 'languages']] },
  { en: 'Access & communication', ar: 'الوصول والتواصل', items: [['Contacts', 'طلبات التواصل', 'contacts', 'contacts'], ['Users', 'المستخدمون', 'users', 'users'], ['Sessions', 'الجلسات', 'sessions', 'sessions'], ['Security', 'الأمان', 'security', 'security']] },
  { en: 'System', ar: 'النظام', items: [['SafeScan', 'SafeScan', 'safescan', 'safescan'], ['Updates', 'التحديثات', 'updates', 'updates'], ['Settings', 'الإعدادات', 'settings', 'settings']] },
];

export function AdminIcon({ name, className = '' }: { name: string; className?: string }) {
  return <img className={`nx-admin-icon ${className}`} src={`/assets/admin/icons/${name}.svg`} width="32" height="32" alt="" aria-hidden="true" />;
}

// The shared shell owns navigation; pages retain their section marker.
export function AdminNav({ active = 'Overview' }: { active?: string }) {
  return <span className="sr-only" data-admin-section={active} aria-hidden="true" />;
}

export function AdminShell({ children }: { children: ReactNode }) {
  const brandProfile = useBrand();
  const page = usePage<{ locale?: string; adminPrefix?: string; canManageBrand?: boolean; canManageSiteTools?: boolean }>();
  const ar = page.props.locale === 'ar';
  const canManageSiteTools = page.props.canManageSiteTools === true;
  const prefix = page.props.adminPrefix ?? '/secure-control';
  const current = page.url.split('?')[0].replace(/\/$/, '');
  const [open, setOpen] = useState(false);
  const dialog = useRef<HTMLDialogElement>(null);
  const trigger = useRef<HTMLButtonElement>(null);
  const t = (en: string, arabic: string) => ar ? arabic : en;
  useEffect(() => {
    document.documentElement.lang = ar ? 'ar' : 'en';
    document.documentElement.dir = ar ? 'rtl' : 'ltr';
    return () => { document.documentElement.dir = 'ltr'; };
  }, [ar]);
  useEffect(() => {
    if (open && !dialog.current?.open) dialog.current?.showModal();
    if (!open && dialog.current?.open) dialog.current?.close();
  }, [open]);
  useEffect(() => {
    const before = document.body.style.overflow;
    if (open) document.body.style.overflow = 'hidden';
    return () => { document.body.style.overflow = before; };
  }, [open]);
  useEffect(() => {
    const desktop = window.matchMedia('(min-width: 1024px)');
    const resize = () => { if (desktop.matches) setOpen(false); };
    desktop.addEventListener('change', resize);
    return () => desktop.removeEventListener('change', resize);
  }, []);
  const close = () => { setOpen(false); trigger.current?.focus(); };
  const navigation = <nav aria-label={t('Administration', 'إدارة الموقع')}>
    {groups.filter(group => group.items.some(item => !brandProfile.enabled || !['safescan','updates','deployments','our-work','settings','languages','content'].includes(item[2]))).map(group => <section className="nx-admin-nav-group" key={group.en}>
      <h2>{t(group.en, group.ar)}</h2>
      {group.items.filter(item => !brandProfile.enabled || !['safescan','updates','deployments','our-work','settings','languages','content'].includes(item[2])).map(([en, arabic, path, icon]) => {
        const href = `${prefix}/${path}`;
        return <Link key={en} href={href} onClick={close} aria-current={current === href.replace(/\/$/, '') ? 'page' : undefined}>
          <AdminIcon name={icon} /><span>{t(en, arabic)}</span>
        </Link>;
      })}
    </section>)}
    {canManageSiteTools && <section className="nx-admin-nav-group">
      <h2>{t('Site management', 'إدارة الموقع')}</h2>
      {[
        ['System health & licensing', 'حالة النظام والترخيص', 'system-health', 'settings'],
        ['Site assessment', 'فحص الموقع', 'site-assessment', 'safescan'],
        ['Provider integrations', 'ربط الخدمات', 'integrations', 'connections'],
        ['Analytics & alerts', 'الزيارات والتنبيهات', 'visitor-analytics', 'audit'],
        ['Security Center', 'مركز الأمان', 'security-center', 'security'],
        ['SEO Intelligence', 'تدقيق SEO', 'seo-intelligence', 'overview'],
        ['Brand identity & content', 'هوية الشركة والمحتوى', 'branding', 'settings'],
        ...(brandProfile.enabled ? [
          ['Software updates', 'تحديثات البرنامج', 'siteos-updates', 'deployments'] as const,
          ['License', 'الترخيص', 'license', 'verified'] as const,
        ] : []),
      ].filter(item => brandProfile.enabled || item[2] !== 'branding').map(([en, arabic, path, icon]) => <a key={path} href={`${prefix}/${path}`} onClick={close} aria-current={current === `${prefix}/${path}` ? 'page' : undefined}>
        <AdminIcon name={icon} /><span>{t(en, arabic)}</span>
      </a>)}
    </section>}
  </nav>;
  const brand = <Link className="nx-admin-brand" href={`${prefix}/`} onClick={close}><img src={brandProfile.logo} width="48" height="48" alt="" /><span>{brandProfile.name}<small>{t('Administration', 'لوحة الإدارة')}</small></span></Link>;
  return <div className="nx-admin-shell" dir={ar ? 'rtl' : 'ltr'}>
    <aside className="nx-admin-sidebar">{brand}{navigation}<a className="nx-admin-public-link" href="/">{t('View public website', 'عرض الموقع العام')}</a></aside>
    <div className="nx-admin-workspace">
      <header className="nx-admin-toolbar">
        <button ref={trigger} className="nx-admin-menu-toggle" onClick={() => setOpen(true)} aria-haspopup="dialog" aria-expanded={open}><AdminIcon name="work" />{t('Menu', 'القائمة')}</button>
        <span className="nx-admin-toolbar-title">{t(`${brandProfile.name} Control Center`, `مركز تحكم ${brandProfile.name}`)}</span>
        <label className="nx-admin-locale"><AdminIcon name="languages" /><span className="sr-only">{t('Administration language', 'لغة الإدارة')}</span><select aria-label={t('Administration language', 'لغة الإدارة')} value={ar ? 'ar' : 'en'} onChange={event => router.get(current || `${prefix}/`, { lang: event.target.value }, { preserveState: false, preserveScroll: true })}><option value="en">English</option><option value="ar">العربية</option></select></label>
      </header>
      <div className="nx-admin-content">{children}</div>
    </div>
    <dialog ref={dialog} className="nx-admin-drawer" onCancel={close} onClose={() => setOpen(false)} aria-label={t('Administration menu', 'قائمة الإدارة')}>
      <div className="nx-admin-drawer-heading">{brand}<button onClick={close}>{t('Close', 'إغلاق')}</button></div>{navigation}
    </dialog>
  </div>;
}
