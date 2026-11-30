import { Link, router, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState, type ReactNode } from 'react';

const groups = [
  { en: 'Operations', ar: 'العمليات', items: [['Overview', 'نظرة عامة', '', 'overview'], ['Command', 'مركز القيادة', 'security-command', 'command'], ['Audit', 'سجل التدقيق', 'audit', 'audit']] },
  { en: 'Publishing', ar: 'المحتوى والنشر', items: [['Content', 'المحتوى', 'content', 'content'], ['Our Work', 'أعمالنا', 'our-work', 'work'], ['Deployments', 'عمليات النشر', 'deployments', 'deployments'], ['Languages', 'اللغات', 'languages', 'languages'], ['Redirect Manager', 'إدارة الروابط المختصرة', 'redirects', 'redirect-link']] },
  { en: 'Access & communication', ar: 'الوصول والتواصل', items: [['Mail Center', 'مركز البريد', 'mail-center', 'contacts'], ['Contacts', 'طلبات التواصل', 'contacts', 'contacts'], ['Users', 'المستخدمون', 'users', 'users'], ['Sessions', 'الجلسات', 'sessions', 'sessions'], ['Security', 'الأمان', 'security', 'security']] },
  { en: 'System', ar: 'النظام', items: [['SafeScan', 'SafeScan', 'safescan', 'safescan'], ['Updates', 'التحديثات', 'updates', 'updates'], ['Settings', 'الإعدادات', 'settings', 'settings']] },
];

const mailGroups = [
  { en: 'Mail', ar: 'البريد', owner: true, items: [
    ['Dashboard', 'لوحة البريد', 'mail-center/statistics', 'overview'],
    ['Compose & drafts', 'الإنشاء والمسودات', 'mail-center', 'mail'],
    ['Inbox', 'الوارد', 'mail-center/inbox', 'mail'],
    ['Sent', 'المرسلة', 'mail-center/sent', 'mail'],
    ['Outbox', 'الصادر', 'mail-center/outbox', 'mail'],
    ['Scheduled', 'المجدولة', 'mail-center/scheduled', 'mail'],
  ] },
  { en: 'Management', ar: 'الإدارة', owner: true, items: [
    ['Mail accounts', 'حسابات البريد', 'mail-center/accounts', 'users'],
    ['Sender identities & signatures', 'هويات المرسلين والتوقيعات', 'mail-center/identities', 'users'],
    ['Contacts', 'جهات الاتصال', 'mail-center/library/contacts', 'contacts'],
    ['Templates', 'القوالب', 'mail-center/library/templates', 'content'],
    ['Domains', 'النطاقات', 'mail-center/domains', 'settings'],
  ] },
  { en: 'Security', ar: 'الأمان', owner: false, items: [
    ['Users', 'المستخدمون', 'users', 'users'],
    ['Sessions', 'الجلسات', 'sessions', 'sessions'],
    ['Security', 'الأمان', 'security', 'security'],
    ['SafeScan', 'SafeScan', 'safescan', 'safescan'],
    ['Audit', 'سجل التدقيق', 'audit', 'audit'],
  ] },
  { en: 'System', ar: 'النظام', owner: false, items: [
    ['Updates', 'التحديثات', 'updates', 'updates'],
    ['Server Management', 'إدارة الخادم', 'settings', 'settings'],
    ['Languages', 'اللغات', 'languages', 'languages'],
  ] },
];

export function AdminIcon({ name, className = '' }: { name: string; className?: string }) {
  return <img className={`nx-admin-icon ${className}`} src={`/assets/admin/icons/${name}.svg`} width="32" height="32" alt="" aria-hidden="true" />;
}

// The shared shell owns navigation; pages retain their section marker.
export function AdminNav({ active = 'Overview' }: { active?: string }) {
  return <span className="sr-only" data-admin-section={active} aria-hidden="true" />;
}

export function AdminShell({ children }: { children: ReactNode }) {
  const page = usePage<{ locale?: string; edition?: string; adminPrefix?: string; canManageRedirects?: boolean; canManageMailCenter?: boolean }>();
  const standalone = page.props.edition === 'mail-center';
  const ar = page.props.locale === 'ar';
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
  const visibleGroups = standalone ? mailGroups.filter(group => !group.owner || page.props.canManageMailCenter) : groups;
  const navigation = <nav aria-label={standalone ? t('Mail Center', 'مركز البريد') : t('Administration', 'إدارة الموقع')}>
    {visibleGroups.map(group => <section className="nx-admin-nav-group" key={group.en}>
      <h2>{t(group.en, group.ar)}</h2>
      {group.items.map(([en, arabic, path, icon]) => {
        if (path === 'mail-center' && !page.props.canManageMailCenter) return null;
        if (standalone && path === 'settings' && !page.props.canManageMailCenter) return null;
        if (path === 'redirects' && !page.props.canManageRedirects) return null;
        const href = `${prefix}/${path}`;
        return <Link key={en} href={href} onClick={close} aria-current={current === href.replace(/\/$/, '') || (path === 'mail-center' && current.startsWith(href + (standalone ? '/drafts/' : '/'))) ? 'page' : undefined}>
          {path === 'mail-center' || icon === 'mail' ? <img src="/assets/mail-center/mail.svg" width="32" height="32" className="nx-admin-icon" alt="" /> : <AdminIcon name={icon} />}<span>{t(en, arabic)}</span>
        </Link>;
      })}
    </section>)}
  </nav>;
  const brand = <Link className="nx-admin-brand" href={`${prefix}/`} onClick={close}><img src="/assets/corporate/seal-nav.webp" width="48" height="48" alt="" /><span>NEXVARY<small>{standalone ? t('Mail Center', 'مركز البريد') : t('Administration', 'لوحة الإدارة')}</small></span></Link>;
  return <div className="nx-admin-shell" dir={ar ? 'rtl' : 'ltr'}>
    <aside className="nx-admin-sidebar">{brand}{navigation}{!standalone && <a className="nx-admin-public-link" href="/">{t('View public website', 'عرض الموقع العام')}</a>}</aside>
    <div className="nx-admin-workspace">
      <header className="nx-admin-toolbar">
        <button ref={trigger} className="nx-admin-menu-toggle" onClick={() => setOpen(true)} aria-haspopup="dialog" aria-expanded={open}><AdminIcon name="work" />{t('Menu', 'القائمة')}</button>
        <span className="nx-admin-toolbar-title">{standalone ? t('NEXVARY Mail Center', 'مركز بريد NEXVARY') : t('NEXVARY Control Center', 'مركز تحكم NEXVARY')}</span>
        <label className="nx-admin-locale"><AdminIcon name="languages" /><span className="sr-only">{t('Administration language', 'لغة الإدارة')}</span><select aria-label={t('Administration language', 'لغة الإدارة')} value={ar ? 'ar' : 'en'} onChange={event => router.get(current || `${prefix}/`, { lang: event.target.value }, { preserveState: false, preserveScroll: true })}><option value="en">English</option><option value="ar">العربية</option></select></label>
      </header>
      <div className="nx-admin-content">{children}</div>
    </div>
    <dialog ref={dialog} className="nx-admin-drawer" onCancel={close} onClose={() => setOpen(false)} aria-label={t('Administration menu', 'قائمة الإدارة')}>
      <div className="nx-admin-drawer-heading">{brand}<button onClick={close}>{t('Close', 'إغلاق')}</button></div>{navigation}
    </dialog>
  </div>;
}
