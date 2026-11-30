import { router, usePage } from '@inertiajs/react';
import { useEffect, useState, type ReactNode } from 'react';

type Theme = 'system' | 'light' | 'dark';
const storageKey = 'nexvary-mail-center-theme';

function readTheme(): Theme {
  try {
    const saved = window.localStorage.getItem(storageKey);
    return saved === 'light' || saved === 'dark' ? saved : 'system';
  } catch {
    return 'system';
  }
}

export function MailCenterPage({ children }: { children: ReactNode }) {
  const arabic = usePage<{ locale: string }>().props.locale === 'ar';
  const [theme, setTheme] = useState<Theme>(readTheme);
  const [retryAt, setRetryAt] = useState<number | null>(null);

  useEffect(() => router.on('httpException', event => {
    const { status, headers } = event.detail.response;
    if (status !== 429) return;

    const retry = headers['retry-after'];
    const now = Date.now();
    const deadline = retry && /^\d+$/.test(retry) ? now + Number(retry) * 1000 : Date.parse(retry ?? '');
    setRetryAt(Number.isFinite(deadline) && deadline > now ? deadline : now + 60_000);
    return false;
  }), []);

  useEffect(() => {
    if (retryAt === null) return;
    const timer = window.setTimeout(() => setRetryAt(null), retryAt - Date.now());
    return () => window.clearTimeout(timer);
  }, [retryAt]);

  const retryTime = retryAt === null ? null : new Intl.DateTimeFormat(arabic ? 'ar' : 'en', {
    dateStyle: 'short', timeStyle: 'medium',
  }).format(retryAt);

  return (
    <main className="mail-center" data-theme={theme} dir={arabic ? 'rtl' : 'ltr'}>
      <div className="mail-center__preferences">
        <label>
          {arabic ? 'المظهر' : 'Appearance'}
          <select value={theme} onChange={event => {
            const value = event.target.value;
            if (value !== 'system' && value !== 'light' && value !== 'dark') return;
            setTheme(value);
            try {
              window.localStorage.setItem(storageKey, value);
            } catch {
              // The selection still applies in the current view.
            }
          }}>
            <option value="system">{arabic ? 'النظام' : 'System'}</option>
            <option value="light">{arabic ? 'فاتح' : 'Light'}</option>
            <option value="dark">{arabic ? 'داكن' : 'Dark'}</option>
          </select>
        </label>
      </div>
      {retryTime && <p className="mail-center__panel" role="alert">{arabic
        ? <>بلغت حد الطلبات. حاول مجددًا بعد <bdi>{retryTime}</bdi>.</>
        : <>Request limit reached. Try again after <bdi>{retryTime}</bdi>.</>}</p>}
      {children}
    </main>
  );
}
