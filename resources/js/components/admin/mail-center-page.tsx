import { usePage } from '@inertiajs/react';
import { useState, type ReactNode } from 'react';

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
      {children}
    </main>
  );
}
