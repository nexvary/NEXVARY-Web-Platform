import { Head, useForm, usePage } from '@inertiajs/react';
import { LockKeyhole } from 'lucide-react';
import type { FormEvent } from 'react';

export default function ConfirmPassword({ confirmUrl }: { confirmUrl: string }) {
  const ar = usePage<{ locale: string }>().props.locale === 'ar';
  const t = (en: string, arabic: string) => ar ? arabic : en;
  const form = useForm({ password: '' });
  const submit = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    form.post(confirmUrl);
  };

  return <>
    <Head title={t('Confirm password', 'تأكيد كلمة المرور')} />
    <main dir={ar ? 'rtl' : 'ltr'} className="grid min-h-screen place-items-center bg-slate-950 px-4 text-white">
      <form onSubmit={submit} className="w-full max-w-md rounded-3xl border border-cyan-300/15 bg-slate-900/70 p-6 shadow-2xl">
        <LockKeyhole className="text-cyan-300" aria-hidden="true" />
        <h1 className="mt-4 text-2xl font-black">{t('Confirm your password', 'أكّد كلمة المرور')}</h1>
        <p className="mt-2 text-sm leading-6 text-slate-400">{t('Confirm your password to continue this protected action.', 'أكّد كلمة المرور لمتابعة هذا الإجراء المحمي.')}</p>
        <label className="mt-5 grid gap-2">
          {t('Password', 'كلمة المرور')}
          <input autoFocus autoComplete="current-password" type="password" value={form.data.password} onChange={event => form.setData('password', event.target.value)} className="min-h-12 w-full rounded-xl border border-white/10 bg-slate-950 px-3" required />
        </label>
        {form.errors.password && <p role="alert" className="mt-2 text-sm text-rose-300">{form.errors.password}</p>}
        <button disabled={form.processing} className="mt-5 min-h-12 w-full rounded-xl border border-cyan-300/20 bg-cyan-300/10 font-semibold text-cyan-100 disabled:opacity-50">
          {t('Continue securely', 'متابعة بأمان')}
        </button>
      </form>
    </main>
  </>;
}
