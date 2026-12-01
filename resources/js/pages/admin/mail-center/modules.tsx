import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { AdminNav } from '../../../components/admin/admin-nav';
import { MailCenterPage } from '../../../components/admin/mail-center-page';
import './mail-center.css';

type Module = 'rich_templates' | 'privacy_inspector' | 'confidential';
type Props = { modules: Record<Module, boolean>; draftsUrl: string; updateUrl: string };
type Translate = (en: string, ar: string) => string;

export default function MailCenterModules({ modules, draftsUrl, updateUrl }: Props) {
  const arabic = usePage<{ locale: string }>().props.locale === 'ar';
  const t: Translate = (en, ar) => arabic ? ar : en;
  const title = t('Mail Center modules', 'وحدات مركز البريد');

  return <MailCenterPage>
    <Head title={title} />
    <AdminNav active="Mail Center" />
    <div className="mail-center__surface">
      <header className="mail-center__header">
        <h1>{title}</h1>
        <Link className="mail-center__button" href={draftsUrl}>{t('Drafts', 'المسودات')}</Link>
      </header>
      <ModuleToggle name="rich_templates" enabled={modules.rich_templates} url={updateUrl} t={t}
        title={t('Professional templates', 'القوالب الاحترافية')}
        explanation={t('Show the catalog and enable new rich templates. Saved rich templates remain available when this option is off.', 'اعرض المكتبة وأتح إنشاء قوالب منسّقة جديدة. تظل القوالب المنسّقة المحفوظة متاحة عند إيقاف هذا الخيار.')} />
      <ModuleToggle name="privacy_inspector" enabled={modules.privacy_inspector} url={updateUrl} t={t}
        title={t('Privacy inspector', 'فاحص الخصوصية')}
        explanation={t('Check linked account references, attachment filenames and PNG metadata during delivery review.', 'افحص الإشارات إلى الحسابات المرتبطة وأسماء المرفقات وبيانات PNG الوصفية عند مراجعة الإرسال.')} />
      <ModuleToggle name="confidential" enabled={modules.confidential} url={updateUrl} t={t}
        title={t('Confidential reader', 'قارئ البريد السري')}
        explanation={t('Allow issuing and opening confidential links. While disabled, existing links are unavailable and their expiry continues.', 'أتح إنشاء الروابط السرية وفتحها. تتوقف الروابط القائمة عن العمل أثناء التعطيل ويستمر احتساب مدة صلاحيتها.')} />
    </div>
  </MailCenterPage>;
}

function ModuleToggle({ name, enabled, url, t, title, explanation }: {
  name: Module; enabled: boolean; url: string; t: Translate; title: string; explanation: string;
}) {
  const form = useForm({ module: name, enabled: !enabled });
  const heading = `mail-module-${name}`;
  return <section className="mail-center__panel" aria-labelledby={heading}>
    <h2 id={heading}>{title}</h2>
    <p>{explanation}</p>
    <p role="status">{enabled ? t('Enabled', 'مفعّلة') : t('Disabled', 'متوقفة')}</p>
    <form onSubmit={event => {
      event.preventDefault();
      form.transform(() => ({ module: name, enabled: !enabled }));
      form.put(url, { preserveScroll: true });
    }}>
      <button type="submit" className="mail-center__button" disabled={form.processing}>
        {enabled ? t('Disable', 'إيقاف') : t('Enable', 'تفعيل')}
      </button>
      {Object.values(form.errors).length > 0 && <p role="alert">{Object.values(form.errors).join(' ')}</p>}
    </form>
  </section>;
}
