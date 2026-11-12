import { Head, router, useForm, usePage } from '@inertiajs/react';
import { FormEvent } from 'react';
import { AdminIcon, AdminNav } from '../../components/admin/admin-nav';
import { NxCard } from '../../components/ui/nx-card';

type UserRow = { id: number; name: string; email: string; role: string; is_admin: boolean; email_verified: boolean; mfa_enabled: boolean; created_at: string };

const roles = ['viewer', 'editor', 'security', 'admin', 'owner'] as const;
const roleLabels: Record<string, string> = { viewer: 'مشاهد', editor: 'محرر', security: 'مسؤول أمان', admin: 'مدير', owner: 'مالك الموقع' };

export default function Users({ users, currentUserId }: { users: UserRow[]; currentUserId: number }) {
  const page = usePage<{ locale?: string; adminPrefix?: string }>();
  const ar = page.props.locale === 'ar';
  const prefix = page.props.adminPrefix ?? '/secure-control';
  const t = (en: string, arabic: string) => ar ? arabic : en;
  const currentUser = users.find((user) => user.id === currentUserId);
  const canCreate = currentUser?.role === 'owner';
  const createForm = useForm({ name: '', email: '', password: '', password_confirmation: '', role: 'owner', current_password: '', identity_confirmed: false });

  const updateRole = (user: UserRow, role: string) => {
    router.post(`${prefix}/users/${user.id}/role`, { role }, { preserveScroll: true });
  };

  const createUser = (event: FormEvent) => {
    event.preventDefault();
    createForm.post(`${prefix}/users`, {
      preserveScroll: true,
      onSuccess: () => createForm.reset(),
    });
  };

  return <><Head title={t("Owners & administrators", "المالكون والمديرون")} /><main className="min-h-screen bg-slate-950 px-4 py-7 text-white sm:px-8"><div className="mx-auto max-w-7xl"><AdminNav active="Users" />
    <div className="mb-6 flex items-center gap-3"><AdminIcon name="users" /><div><h1 className="text-3xl font-black">{t("Users & Roles", "المالكون والمديرون")}</h1><p className="text-sm text-slate-400">{t("Explicit administrative roles with identity and MFA posture.", "إدارة حسابات المالكين والمديرين وصلاحياتهم وحالة التحقق.")}</p></div></div>

    {canCreate && <NxCard className="mb-6 p-5 sm:p-6"><div className="mb-5 flex items-center gap-3"><AdminIcon name="users" /><div><h2 className="text-xl font-black">{t("Create administrator", "إضافة مالك أو مدير")}</h2><p className="text-sm text-slate-400">{t("Create a second trusted account without exposing or changing the owner password.", "أنشئ حسابًا مستقلاً لشخص موثوق بصلاحيات مالك أو مدير.")}</p></div></div>
      {Object.values(createForm.errors).length > 0 && <div role="alert" className="mb-4 rounded-xl border border-red-400/25 bg-red-500/10 p-4 text-sm text-red-200">{Object.values(createForm.errors).map((error)=><div key={error}>{error}</div>)}</div>}
      <form onSubmit={createUser} className="grid gap-4 md:grid-cols-2">
        <label className="text-sm text-slate-300">{t("Name", "الاسم")}<input className="mt-2 min-h-12 w-full rounded-xl border border-cyan-300/15 bg-slate-900 px-4 text-white" value={createForm.data.name} onChange={(event)=>createForm.setData('name',event.target.value)} required /></label>
        <label className="text-sm text-slate-300">{t("Email", "البريد الإلكتروني")}<input type="email" className="mt-2 min-h-12 w-full rounded-xl border border-cyan-300/15 bg-slate-900 px-4 text-white" value={createForm.data.email} onChange={(event)=>createForm.setData('email',event.target.value)} required /></label>
        <label className="text-sm text-slate-300">{t("Password", "كلمة مرور الحساب الجديد")}<input type="password" autoComplete="new-password" minLength={12} className="mt-2 min-h-12 w-full rounded-xl border border-cyan-300/15 bg-slate-900 px-4 text-white" value={createForm.data.password} onChange={(event)=>createForm.setData('password',event.target.value)} required /></label>
        <label className="text-sm text-slate-300">{t("Confirm password", "تأكيد كلمة المرور الجديدة")}<input type="password" autoComplete="new-password" minLength={12} className="mt-2 min-h-12 w-full rounded-xl border border-cyan-300/15 bg-slate-900 px-4 text-white" value={createForm.data.password_confirmation} onChange={(event)=>createForm.setData('password_confirmation',event.target.value)} required /></label>
        <label className="text-sm text-slate-300">{t("Role", "الصلاحية")}<select className="mt-2 min-h-12 w-full rounded-xl border border-cyan-300/15 bg-slate-900 px-4 text-white" value={createForm.data.role} onChange={(event)=>createForm.setData('role',event.target.value)}>{roles.map((role)=><option key={role} value={role}>{ar ? roleLabels[role] : role}</option>)}</select></label>
        <label className="text-sm text-slate-300">{t('Your current password', 'كلمة مرورك الحالية')}<input type="password" autoComplete="current-password" className="mt-2 min-h-12 w-full rounded-xl border bg-slate-900 px-4 text-white" value={createForm.data.current_password} onChange={event=>createForm.setData('current_password',event.target.value)} required /></label>
        <label className="flex items-start gap-3 text-sm text-slate-300 md:col-span-2"><input type="checkbox" className="mt-1 h-5 w-5 shrink-0" checked={createForm.data.identity_confirmed} onChange={event=>createForm.setData('identity_confirmed',event.target.checked)} required /><span>{t('I confirm this trusted person owns the supplied email. The account will be marked verified. An owner has full site access, including accounts and updates.', 'أؤكد أن هذا الشخص موثوق ويملك البريد المدخل. سيُعلَّم الحساب بأنه متحقق. مالك الموقع يملك صلاحيات كاملة، بما فيها الحسابات والتحديثات.')}</span></label>
        <div className="flex items-end"><button type="submit" disabled={createForm.processing} className="nx-btn nx-btn-primary min-h-12 w-full md:w-auto">{createForm.processing ? t('Creating…', 'جارٍ الإنشاء…') : t('Create account', 'إنشاء الحساب')}</button></div>
      </form>
      <p className="mt-4 text-xs text-slate-500">{t('Use a unique password of at least 12 characters. Share it with its owner through a private channel.', 'استخدم كلمة مرور فريدة من 12 حرفًا على الأقل، وسلّمها لصاحب الحساب عبر وسيلة خاصة.')}</p>
    </NxCard>}

    <NxCard className="overflow-x-auto p-0"><table className="w-full min-w-[760px] text-start text-sm"><thead className="border-b border-white/10 text-xs uppercase tracking-wider text-slate-500"><tr><th className="px-5 py-4">{t("Identity", "الهوية")}</th><th className="px-5 py-4">{t("Role", "الصلاحية")}</th><th className="px-5 py-4">{t("Verification", "التحقق")}</th><th className="px-5 py-4">{t("MFA", "التحقق بخطوتين")}</th><th className="px-5 py-4">{t("Admin", "إدارة")}</th></tr></thead><tbody className="divide-y divide-white/5">{users.map((user)=><tr key={user.id}><td className="px-5 py-4"><strong>{user.name}</strong><div className="mt-1 text-xs text-slate-500">{user.email}{user.id===currentUserId ? t(' · you', ' · أنت') : ''}</div></td><td className="px-5 py-4"><select aria-label={`Role for ${user.email}`} value={user.role} disabled={!canCreate || (user.id===currentUserId && user.role==='owner')} onChange={(event)=>updateRole(user,event.target.value)} className="min-h-11 rounded-xl border border-cyan-300/15 bg-slate-900 px-3">{roles.map(role=><option key={role} value={role}>{ar ? roleLabels[role] : role}</option>)}</select></td><td className="px-5 py-4 text-slate-300">{user.email_verified ? t('Verified', 'متحقق') : t('Pending', 'قيد الانتظار')}</td><td className="px-5 py-4 text-slate-300">{user.mfa_enabled ? t('Enabled', 'مفعّل') : t('Pending', 'قيد الانتظار')}</td><td className="px-5 py-4">{user.is_admin?<span className="inline-flex items-center gap-1 text-emerald-300"><AdminIcon name="verified" />{t("Yes", "نعم")}</span>:<span className="text-slate-500">{t("No", "لا")}</span>}</td></tr>)}</tbody></table></NxCard></div></main></>;
}
