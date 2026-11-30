import { Head, useForm } from '@inertiajs/react';
import { Passkeys } from '@laravel/passkeys';
import { Fingerprint } from 'lucide-react';
import { useState, type FormEvent } from 'react';

export default function Login({ locale = 'ar', adminPrefix = '/secure-control', edition }: { locale?: string; adminPrefix?: string; edition?: string }) {
  const standalone = edition === 'mail-center';
  const [arabic, setArabic] = useState(locale === 'ar');
  const t = (ar: string, en: string) => arabic ? ar : en;
  const [showPassword, setShowPassword] = useState(false);
  const form = useForm({ email: '', password: '', remember: false });
  const [passkeyBusy, setPasskeyBusy] = useState(false);
  const [passkeyError, setPasskeyError] = useState<string | null>(null);
  const [loginNotice, setLoginNotice] = useState<string | null>(null);

  const submit = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    setLoginNotice(null);
    // Read the actual form, including values supplied by password managers/autofill.
    const data = new FormData(event.currentTarget);
    form.transform(() => ({ email: String(data.get('email') ?? '').trim(), password: String(data.get('password') ?? ''), remember: data.get('remember') === 'on' }));
    form.post(location.pathname, {
      preserveScroll: true,
      onError: (errors) => {
        const first = Object.values(errors)[0];
        setLoginNotice(first === 'The email address or password is incorrect.' ? t('البريد الإلكتروني أو كلمة المرور غير صحيحة.', first) : first === 'This account does not have administrative access.' ? t('هذا الحساب لا يملك صلاحية دخول الإدارة.', first) : typeof first === 'string' ? first : t('تعذر تسجيل الدخول. راجع بيانات الحساب.', 'Sign-in was rejected. Check the account details.'));
      },
      onSuccess: (page) => {
        if (page.component === 'auth/login') setLoginNotice(t('لم يكتمل تسجيل الدخول. أعد المحاولة أو تواصل مع مسؤول الموقع.', 'Sign-in did not complete. Retry or contact the site administrator.'));
      },
      onHttpException: (response) => {
        const message = response.status === 419
          ? t('انتهت جلسة الأمان. حدّث الصفحة ثم حاول مجددًا.', 'Your security session expired. Reload the page and try again.')
          : response.status === 429
            ? t('محاولات كثيرة. انتظر دقيقة ثم حاول مجددًا.', 'Too many attempts. Wait a minute and try again.')
            : t('تعذر إكمال الدخول بسبب استجابة الخادم. رمز الحالة: ', 'The server could not complete sign-in. Status: ') + response.status;
        setLoginNotice(message);
        return false;
      },
      onNetworkError: () => {
        setLoginNotice(t('تعذر الاتصال بالخادم. تحقق من اتصال الإنترنت ثم أعد المحاولة.', 'Cannot reach the server. Check your connection and retry.'));
        return false;
      },
    });
  };

  const signInWithPasskey = async () => {
    setPasskeyBusy(true);
    setPasskeyError(null);
    try {
      const prefix = location.pathname.split('/').filter(Boolean)[0] ?? 'secure-access';
      await Passkeys.verify({ routes: { options: `/${prefix}/passkeys/login/options`, submit: `/${prefix}/passkeys/login` } });
      location.href = adminPrefix;
    } catch (error) {
      setPasskeyError(error instanceof Error ? error.message : 'Passkey sign-in was not completed.');
    } finally {
      setPasskeyBusy(false);
    }
  };

  const errors = Object.values(form.errors);

  return (
    <main className="nx-auth-page" dir={arabic ? 'rtl' : 'ltr'}>
      <Head title={standalone ? 'Secure Access — NEXVARY Mail Center' : 'Secure Access — NEXVARY'}><meta name="robots" content="noindex,nofollow,noarchive" /></Head>
      <section className="nx-auth-card">
        <div className="nx-about-emblem nx-auth-emblem" aria-hidden="true"><img src="/assets/corporate/seal-nav.webp" width="160" height="160" alt="" /></div>
        <button type="button" className="nx-auth-switch" onClick={() => setArabic(!arabic)}>{arabic ? 'English' : 'العربية'}</button>
        <p className="nx-kicker">{t('دخول الإدارة الخاص', 'PRIVATE ADMIN ACCESS')}</p>
        <h1>{standalone ? t('مركز بريد NEXVARY', 'NEXVARY Mail Center') : t('بوابة NEXVARY الآمنة', 'NEXVARY Secure Portal')}</h1>
        <p className="nx-auth-note">{standalone ? t('سجّل الدخول بحساب إدارة مركز البريد.', 'Sign in with your Mail Center administrator account.') : t('سجّل الدخول بحساب إدارة الموقع. حساب الاستضافة cPanel منفصل عن هذا الحساب.', 'Sign in with your website administrator account. Your cPanel hosting account is separate.')}</p>
        {(loginNotice || errors.length > 0) && (
          <div className="nx-auth-error" role="alert" aria-live="assertive">
            <strong>{t('تعذر تسجيل الدخول', 'Sign-in failed.')}</strong>
            <div>{loginNotice ?? errors[0]}</div>
          </div>
        )}
        <form method="post" onSubmit={submit}>
          <label>{t('البريد الإلكتروني', 'Email')}<input name="email" id="login-email" dir="ltr" autoCapitalize="none" spellCheck={false} autoComplete="username webauthn" type="email" value={form.data.email} onChange={(event) => form.setData('email', event.target.value)} required /></label>
          <label>{t('كلمة المرور', 'Password')}<input name="password" id="login-password" autoComplete="current-password" type={showPassword ? 'text' : 'password'} value={form.data.password} onChange={(event) => form.setData('password', event.target.value)} required /></label>
          <button className="nx-auth-switch" type="button" aria-controls="login-password" aria-pressed={showPassword} onClick={() => setShowPassword(!showPassword)}>{showPassword ? t('إخفاء كلمة المرور', 'Hide password') : t('إظهار كلمة المرور', 'Show password')}</button>
          <label className="nx-checkbox"><input name="remember" type="checkbox" checked={form.data.remember} onChange={(event) => form.setData('remember', event.target.checked)} /> {t('تذكّر هذا الجهاز', 'Remember this device')}</label>
          <button className="nx-btn nx-btn-primary nx-auth-submit" disabled={form.processing} type="submit">{form.processing ? t('جارٍ التحقق…', 'Checking…') : t('تسجيل الدخول الآمن', 'Secure Sign In')}</button>
        </form>
        <button type="button" onClick={signInWithPasskey} disabled={passkeyBusy} className="nx-btn nx-auth-submit mt-3 w-full gap-2"><Fingerprint size={18}/>{passkeyBusy ? t('بانتظار مفتاح المرور…', 'Waiting for passkey…') : t('الدخول بمفتاح المرور', 'Sign in with passkey')}</button>
        {passkeyError&&<p className="nx-auth-error">{passkeyError}</p>}
      </section>
    </main>
  );
}
