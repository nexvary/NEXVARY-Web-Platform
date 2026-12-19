import { Head, useForm, usePage } from '@inertiajs/react';
import { AdminNav } from '../../../components/admin/admin-nav';
import { MailCenterPage } from '../../../components/admin/mail-center-page';
import './mail-center.css';

export default function MailCenterSetup({ setupUrl, failed }: { setupUrl: string; failed: boolean }) {
  const arabic = usePage<{ locale: string }>().props.locale === 'ar';
  const t = (en: string, ar: string) => arabic ? ar : en;
  const form = useForm({});
  const title = t('Activate Mail Center', 'تفعيل مركز البريد');

  return (
    <MailCenterPage>
      <Head title={title} />
      <AdminNav active="Mail Center" />
      <div className="mail-center__surface">
        <header className="mail-center__header">
          <h1><img src="/assets/mail-center/mail.svg" width={24} height={24} alt="" />{title}</h1>
        </header>
        <section className="mail-center__panel">
          <form onSubmit={event => {
            event.preventDefault();
            form.post(setupUrl);
          }}>
            <p>{t('Activate Mail Center to create its database tables. Only the site owner can authorize this step.', 'فعّل مركز البريد لإنشاء جداوله في قاعدة البيانات. يملك مالك الموقع وحده صلاحية تأكيد هذه الخطوة.')}</p>
            {failed && <p className="mail-center__errors" role="alert">{t('Setup did not finish. Check the hosting logs before retrying.', 'لم يكتمل التفعيل. راجع سجلات الاستضافة قبل إعادة المحاولة.')}</p>}
            <div className="mail-center__actions">
              <button className="mail-center__button mail-center__button--primary" type="submit" disabled={form.processing}>
                {form.processing ? t('Activating…', 'جارٍ التفعيل…') : title}
              </button>
            </div>
          </form>
        </section>
      </div>
    </MailCenterPage>
  );
}
