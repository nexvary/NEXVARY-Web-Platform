"""Render additive RankForge public pages; does not change corporate navigation."""
from __future__ import annotations

import argparse
from html import escape
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent / 'public' / 'rankforge'
CONTENT = {
 'en': {
  'nav':['Product','Privacy','Terms','العربية'],
  'tag':'SEARCH INTELLIGENCE. ENGINEERED FOR GROWTH.',
  'title':'NEXVARY RankForge',
  'lead':'A Windows SEO intelligence workspace for technical audits, first-party search performance and evidence-led decisions.',
  'status':'Commercial Preview · Access by arrangement with Nexvary Inc',
  'hero':'Your evidence. Clear priorities.',
  'hero_text':'Review your site, connect the Search Console properties you are authorized to read, and turn measured findings into reviewable work. Missing data remains visible; estimates are not presented as measurements.',
  'cta':'Contact Nexvary for preview access',
  'privacy_link':'Read the RankForge privacy policy',
  'features':[
   ('audit','Technical audits','Review crawl findings and actionable technical issues with their supporting evidence.'),
   ('search-console','Google Search Console','Optionally authorize read-only access through your system browser, select a property and import available performance rows.'),
   ('opportunities','Prioritized work','Review search opportunities, public market evidence and qualitative CRO observations with clear limitations.'),
   ('reports','Reports and history','Keep project evidence locally, compare stored results and export reports you choose to share.')],
  'google_title':'Optional Google connection',
  'google_text':'RankForge requests only webmasters.readonly for its Google integration. It reads property identifiers, permission levels and selected Search Console performance data. This connection does not change ownership, submit sitemaps or edit websites. Google passwords are entered on Google pages in the system browser, not inside RankForge.',
  'boundary':'This commercial preview does not claim Google verification or endorsement. Live authorization depends on a valid Desktop app client, enabled Search Console API, the account permissions and the project’s consent configuration. A distributor-enabled build can supply Nexvary app settings; otherwise advanced setup is required.',
  'limits_title':'Know the limits',
  'limits_text':'Search Console API results may be incomplete or capped and can differ from full property totals. Domain-property data stays separate from URL-prefix project attribution. Optional external AI requires your provider key and explicit consent; provider fees are separate. No specific ranking, traffic or conversion result is guaranteed.',
  'policy_title':'RankForge privacy policy',
  'policy_lead':'This product policy describes the current desktop Google integration and local processing. The separate corporate website policy governs website visits and contact forms.',
  'privacy':[
   ('Who provides RankForge','Nexvary Inc provides NEXVARY RankForge. Contact info@nexvary.com with product or privacy questions. This page concerns the Windows desktop application, not every Nexvary product.'),
   ('Data accessed from Google','When you explicitly connect Google, the application requests the webmasters.readonly scope. It can read Search Console property identifiers and permission levels, plus the performance rows you request: queries, page URLs, clicks, impressions, click-through rate, average position and selected dimensions such as country, device and search appearance. It does not request Gmail, Drive, contacts, passwords or general account-profile access.'),
   ('Purpose and use','The data supports the SEO analysis, opportunity review, history and reports you request. Missing or limited coverage is identified. We do not sell Google API data, use it for advertising, transfer it for surveillance, or use it to develop or train generalized AI models. Our handling and transfer of Google API information must follow the Google API Services User Data Policy, including Limited Use requirements.'),
   ('Storage and protection','OAuth authorization codes are temporary. Access and refresh tokens are handled by the local backend and are not returned in the page’s status responses. On Windows, saved OAuth credentials are encrypted with current-user DPAPI. On other supported development systems they remain session-only. Imported metrics and reports are stored in your local SQLite database. Metric records and exported reports are not asserted to be encrypted by the application. Protect the device and any backup/export copies.'),
   ('Transfers and optional services','The Google connection communicates directly from the desktop application to fixed Google HTTPS authorization and Search Console endpoints. It does not automatically upload your Google metrics or tokens to a Nexvary-operated collection server. The integration does not automatically route Google data to optional AI providers. Public market evidence and optional AI features have separate actions and provider settings; do not supply Google user data to optional services unless that use is permitted by Google’s policies and the relevant provider arrangements. User-created exports and support messages are shared only through the actions you choose outside this integration.'),
   ('Retention and deletion','Local metric history, reports and backups remain until you remove the relevant files or records. Uninstalling preserves customer data by default. Local Google disconnect removes the app’s stored account authorization; an included distributor app configuration can remain available, and an environment-token override is not removed. Disconnect does not delete prior metrics, reports, exports or backups. Delete those separately when no longer needed. Local disconnect does not revoke the Google-side grant: revoke that grant through your Google Account’s third-party connection settings if desired.'),
   ('Your choices and support','Google connection is optional. You can cancel consent, disconnect locally and revoke Google access. You control which authorized property and period to import. For data you intentionally send to Nexvary support, request access, correction or deletion at info@nexvary.com. Do not email passwords, OAuth files, access/refresh tokens or unredacted credential-bearing logs.'),
   ('Changes and related policies','Any material change in how this integration accesses, uses or shares Google data must be disclosed before that new use. Review the applicable release notes and this policy. Google’s own policies govern its services. See the corporate website privacy policy for public website processing.')],
  'terms_title':'RankForge product terms',
  'terms_lead':'Product-use information for the commercial preview. Access and commercial license arrangements are provided separately by Nexvary.',
  'terms':[
   ('Authorized use','Use RankForge only for sites, properties and data you own or are authorized to assess. Google consent and a commercial license do not grant permission to access someone else’s property.'),
   ('Preview and access','Availability is by arrangement with Nexvary Inc. Features and validated release scope are documented with each preview. A public product page does not provide a download entitlement or establish Google verification.'),
   ('Results and review','Outputs support professional judgment. API coverage limits, crawl samples, qualitative observations and optional AI suggestions require review. No guaranteed Google rank, traffic, conversion improvement or certification is offered.'),
   ('Connections and external services','Google access is optional and read-only in this integration. Account permissions, provider availability, quotas and applicable Google terms continue to apply. Optional AI requires separately supplied credentials and consent; external fees are not included in the application license unless a separate written arrangement says otherwise.'),
   ('Data and protected operations','Protect local files, exports, backups and credentials. Review changes before authorizing any separate CMS operation; live writes are off by default. Removing Google authorization is separate from deleting local history and from revoking a Google-side grant.'),
   ('Commercial questions','Contact info@nexvary.com for license access, support, distribution and any purchase-specific terms. Pricing, payment, refunds and service commitments are governed by the specific agreement supplied for your purchase.')]
 },
 'ar': {
  'nav':['المنتج','الخصوصية','الشروط','English'],
  'tag':'ذكاء البحث. بهندسة تدعم النمو.',
  'title':'NEXVARY RankForge',
  'lead':'مساحة عمل SEO على Windows للتدقيق التقني، وبيانات أداء البحث من المصدر، واتخاذ القرارات بناءً على الأدلة.',
  'status':'معاينة تجارية · الإتاحة بالتنسيق مع Nexvary Inc',
  'hero':'أدلتك أولًا. وأولويات واضحة.',
  'hero_text':'راجع موقعك واربط خصائص Search Console المسموح لك بقراءتها، ثم حوّل النتائج المقاسة إلى مهام قابلة للمراجعة. تظهر البيانات الناقصة بوضوح، ولا تُعرض التقديرات باعتبارها قياسات.',
  'cta':'تواصل مع Nexvary لتجربة المعاينة',
  'privacy_link':'اقرأ سياسة خصوصية RankForge',
  'features':[
   ('audit','التدقيق التقني','راجع نتائج الزحف والمشكلات التقنية القابلة للمعالجة مع الأدلة التي تدعمها.'),
   ('search-console','Google Search Console','امنح صلاحية قراءة اختيارية من متصفح النظام، واختر الموقع، واستورد صفوف الأداء المتاحة.'),
   ('opportunities','ترتيب العمل حسب الأولوية','راجع فرص البحث وأدلة السوق العامة وملاحظات CRO النوعية، مع بيان الحدود بوضوح.'),
   ('reports','التقارير والسجل','احتفظ بأدلة مشروعاتك محليًا، وقارن النتائج المحفوظة، وصدّر التقارير التي تختار مشاركتها.')],
  'google_title':'ربط Google اختياري',
  'google_text':'يطلب تكامل Google في RankForge صلاحية webmasters.readonly فقط. يقرأ معرّفات المواقع وصلاحياتها وبيانات أداء Search Console التي تختارها. لا يغيّر هذا الربط ملكية المواقع ولا يرسل Sitemaps ولا يعدّل المواقع. تُدخل كلمة مرور Google في صفحات Google داخل متصفح النظام، وليس داخل RankForge.',
  'boundary':'هذه المعاينة لا تدّعي اعتماد Google أو تأييدها. يتوقف الربط الحي على عميل Desktop app صالح وتفعيل Search Console API وصلاحيات الحساب وإعداد شاشة الموافقة. يمكن لنسخة مهيأة من الموزّع تضمين إعداد Nexvary العام؛ وخلاف ذلك يلزم الإعداد المتقدم.',
  'limits_title':'اعرف حدود النتائج',
  'limits_text':'قد تكون نتائج Search Console API محدودة أو ناقصة، وقد تختلف عن إجمالي بيانات الموقع. تبقى بيانات خاصية النطاق منفصلة عن نسبتها إلى مشروع URL-prefix. يتطلب الذكاء الاصطناعي الخارجي الاختياري مفتاح مزوّدك وموافقتك، وتُحسب رسومه منفصلة. لا يُضمن ترتيب أو زيارات أو معدل تحويل محدد.',
  'policy_title':'سياسة خصوصية RankForge',
  'policy_lead':'تصف هذه السياسة التكامل الحالي مع Google والمعالجة المحلية في تطبيق سطح المكتب. سياسة الموقع العامة مستقلة وتخص زيارة الموقع ونماذج التواصل.',
  'privacy':[
   ('الجهة المقدمة للمنتج','تقدم Nexvary Inc تطبيق NEXVARY RankForge. للاستفسار عن المنتج أو الخصوصية تواصل عبر info@nexvary.com. تخص هذه الصفحة تطبيق Windows ولا تنطبق تلقائيًا على كل منتجات Nexvary.'),
   ('البيانات المقروءة من Google','عندما تربط Google بنفسك، يطلب التطبيق صلاحية webmasters.readonly. يمكنه قراءة معرّفات مواقع Search Console ومستويات الصلاحية، وصفوف الأداء التي تطلبها: عبارات البحث وروابط الصفحات والنقرات ومرات الظهور ونسبة النقر ومتوسط الموضع والأبعاد المختارة مثل الدولة والجهاز وظهور البحث. لا يطلب Gmail أو Drive أو جهات الاتصال أو كلمات المرور أو صلاحية عامة لملف الحساب.'),
   ('الغرض والاستخدام','تُستخدم البيانات لتحليل SEO ومراجعة الفرص والسجل والتقارير التي تطلبها، مع توضيح حدود التغطية. لا نبيع بيانات Google API ولا نستخدمها للإعلانات ولا ننقلها لأغراض المراقبة ولا لتطوير أو تدريب نماذج ذكاء اصطناعي عامة. يجب أن تتوافق معالجة معلومات Google API ونقلها مع Google API Services User Data Policy ومتطلبات Limited Use.'),
   ('التخزين والحماية','رموز تفويض OAuth مؤقتة. يتعامل الخادم المحلي مع Access وRefresh Tokens ولا يعيدها في استجابات حالة الصفحة. تُشفّر بيانات اعتماد OAuth المحفوظة على Windows باستخدام DPAPI لحساب المستخدم الحالي، وتبقى للجلسة فقط في أنظمة التطوير الأخرى المدعومة. تُحفظ القياسات والتقارير في قاعدة SQLite المحلية. لا ندّعي أن سجلات القياسات والتقارير المصدّرة مشفّرة بواسطة التطبيق؛ احمِ الجهاز والنسخ الاحتياطية والتصدير.'),
   ('النقل والخدمات الاختيارية','يتصل تكامل Google مباشرة من جهازك بنقاط HTTPS الثابتة لتفويض Google وSearch Console. لا يرفع تلقائيًا قياساتك أو Tokens إلى خادم جمع تابع لـNexvary، ولا يوجّه بيانات Google تلقائيًا إلى مزوّدي الذكاء الاصطناعي الاختياريين. لأدلة السوق العامة وميزات AI إجراءات وإعدادات مزوّد مستقلة. لا تُدخل بيانات مستخدمي Google في خدمات اختيارية إلا إذا كان ذلك مسموحًا بسياسات Google وترتيبات المزوّد. ما تصدّره أو ترسله للدعم يتحدد بالإجراءات التي تختارها خارج هذا التكامل.'),
   ('الاحتفاظ والحذف','تبقى القياسات والتقارير والنسخ الاحتياطية المحلية إلى أن تحذف الملفات أو السجلات المعنية. يحافظ إلغاء التثبيت على بيانات العميل افتراضيًا. يفصل حذف الربط المحلي تفويض الحساب المحفوظ؛ وقد يبقى إعداد الموزّع العام متاحًا، ولا يُحذف Token البيئة اليدوي. لا يؤدي الفصل إلى حذف القياسات السابقة أو التقارير أو التصدير أو النسخ الاحتياطية؛ احذفها منفصلة عند انتهاء الحاجة إليها. ولا يلغي الفصل المحلي منح Google؛ يمكنك إلغاء المنح من إعدادات الاتصالات بالجهات الخارجية في حساب Google.'),
   ('خياراتك والدعم','ربط Google اختياري. يمكنك رفض الموافقة أو الفصل محليًا أو إلغاء وصول Google، وأنت تختار الموقع والفترة المسموح لك باستيرادهما. للبيانات التي ترسلها عمدًا إلى دعم Nexvary، يمكنك طلب الوصول أو التصحيح أو الحذف عبر info@nexvary.com. لا ترسل كلمات مرور أو ملفات OAuth أو Access وRefresh Tokens أو سجلات تتضمن بيانات اعتماد مكشوفة بالبريد.'),
   ('التغييرات والسياسات المرتبطة','يجب توضيح أي تغيير جوهري في وصول التكامل إلى بيانات Google أو استخدامها أو مشاركتها قبل الاستخدام الجديد. راجع ملاحظات الإصدار وهذه السياسة. تنطبق سياسات Google على خدماتها، وتخص سياسة الموقع العامة معالجة البيانات في الموقع العام.')],
  'terms_title':'شروط منتج RankForge',
  'terms_lead':'معلومات استخدام المعاينة التجارية. تُقدّم ترتيبات الإتاحة والترخيص التجاري بصورة مستقلة من Nexvary.',
  'terms':[
   ('الاستخدام المصرح','استخدم RankForge فقط مع المواقع والخصائص والبيانات التي تملكها أو يُسمح لك بتقييمها. موافقة Google والترخيص التجاري لا يمنحان حق الوصول إلى ملكية شخص آخر.'),
   ('المعاينة والإتاحة','تُتاح النسخة بالتنسيق مع Nexvary Inc. تُوثّق الوظائف ونطاق التحقق مع كل معاينة. عرض صفحة المنتج لا يمنح حق التحميل ولا يثبت اعتماد Google.'),
   ('النتائج والمراجعة','تدعم النتائج الحكم المهني. تتطلب حدود بيانات API وعينات الزحف والملاحظات النوعية واقتراحات AI الاختيارية مراجعة. لا يُضمن ترتيب Google أو زيارات أو تحسن تحويل أو اعتماد محدد.'),
   ('الربط والخدمات الخارجية','الوصول إلى Google اختياري وللقراءة فقط في هذا التكامل. تظل صلاحيات الحساب وتوفر المزوّد والحصص وشروط Google ذات الصلة سارية. يتطلب AI الاختياري بيانات اعتماد وموافقة مستقلة، ولا تدخل رسومه في ترخيص التطبيق ما لم ينص ترتيب كتابي منفصل على ذلك.'),
   ('البيانات والعمليات المحمية','احمِ الملفات والتصدير والنسخ الاحتياطية وبيانات الاعتماد. راجع التغييرات قبل تفويض أي عملية CMS مستقلة؛ الكتابة المباشرة معطلة افتراضيًا. فصل تفويض Google مستقل عن حذف السجل المحلي وإلغاء منح Google.'),
   ('الاستفسارات التجارية','تواصل عبر info@nexvary.com للإتاحة والترخيص والدعم والتوزيع وأي شروط تخص الشراء. تخضع الأسعار والدفع والاسترداد والتزامات الخدمة للاتفاق المحدد المقدم عند الشراء.')]
 }
}


def page(lang: str, kind: str) -> str:
    c=CONTENT[lang]; ar=lang=='ar'; prefix='../' if ar else ''; asset=prefix+'assets/'
    filename='index.html' if kind=='product' else kind+'.html'
    title=c['title'] if kind=='product' else c['policy_title'] if kind=='privacy' else c['terms_title']
    description=c['lead'] if kind=='product' else c['policy_lead'] if kind=='privacy' else c['terms_lead']
    e=escape
    nav=''.join(f'<a href="{href}">{e(label)}</a>' for href,label in zip(['index.html','privacy.html','terms.html',('../'+filename if ar else 'ar/'+filename)],c['nav']))
    if kind=='product':
        content=f'<p class="eyebrow">{e(c["tag"])}</p><h1>{e(c["title"])}</h1><p class="lead">{e(c["lead"])}</p><p class="meta">{e(c["status"])}</p><section class="panel hero"><h2>{e(c["hero"])}</h2><p>{e(c["hero_text"])}</p><div class="actions"><a class="button" href="mailto:info@nexvary.com">{e(c["cta"])}</a><a href="privacy.html">{e(c["privacy_link"])}</a></div></section><div class="grid">'
        for icon,heading,text in c['features']:
            content+=f'<section class="feature"><img src="{asset}{icon}.webp" width="48" height="48" alt=""><h2>{e(heading)}</h2><p>{e(text)}</p></section>'
        content+=f'</div><section class="panel"><h2>{e(c["google_title"])}</h2><p>{e(c["google_text"])}</p></section><p class="notice">{e(c["boundary"])}</p><section><h2>{e(c["limits_title"])}</h2><p>{e(c["limits_text"])}</p></section>'
    else:
        content=f'<p class="eyebrow">NEXVARY RANKFORGE</p><h1>{e(title)}</h1><p class="lead">{e(description)}</p><div class="policy">'
        for heading,text in c['privacy' if kind=='privacy' else 'terms']:
            content+=f'<section class="panel"><h2>{e(heading)}</h2><p>{e(text)}</p></section>'
        content+='</div>'
    canonical='https://nexvary.com/rankforge/'+('' if kind=='product' else filename)
    if ar: canonical='https://nexvary.com/rankforge/ar/'+('' if kind=='product' else filename)
    foot='معاينة تجارية. لا يُدّعى اعتماد Google أو تأييدها.' if ar else 'Commercial Preview. Google verification or endorsement is not claimed.'
    return f'''<!doctype html>
<html lang="{lang}" dir="{'rtl' if ar else 'ltr'}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#080A09"><meta name="referrer" content="no-referrer"><title>{e(title)} | Nexvary Inc</title><meta name="description" content="{e(description,quote=True)}"><link rel="canonical" href="{canonical}"><link rel="icon" type="image/png" href="{asset}rankforge.png"><link rel="stylesheet" href="{asset}rankforge.css"></head><body><a class="skip" href="#main">{'انتقل للمحتوى' if ar else 'Skip to content'}</a><header><a class="brand" href="index.html"><img src="{asset}rankforge.png" width="52" height="52" alt=""><span>NEXVARY<br>RankForge</span></a><nav aria-label="{'التنقل' if ar else 'Navigation'}">{nav}</nav></header><main id="main">{content}</main><footer><p>Nexvary Inc · <a href="mailto:info@nexvary.com">info@nexvary.com</a></p><p><a href="https://nexvary.com/">{'موقع الشركة' if ar else 'Corporate website'}</a> · <a href="privacy.html">{e(c['nav'][1])}</a> · <a href="terms.html">{e(c['nav'][2])}</a></p><p>{e(foot)}</p><p><a href="https://developers.google.com/terms/api-services-user-data-policy">Google API Services User Data Policy</a> · <a href="https://nexvary.com/privacy">{'خصوصية الموقع العام' if ar else 'Corporate website privacy'}</a></p></footer></body></html>
'''


def main() -> None:
    parser=argparse.ArgumentParser();parser.add_argument('--check',action='store_true');args=parser.parse_args()
    for lang in CONTENT:
        for kind in ['product','privacy','terms']:
            path=ROOT/('ar' if lang=='ar' else '')/('index.html' if kind=='product' else kind+'.html')
            output=page(lang,kind)
            if args.check:
                if not path.exists() or path.read_text()!=output:raise SystemExit(f'Generated page is out of date: {path.name}')
            else:
                path.parent.mkdir(parents=True,exist_ok=True);path.write_text(output,encoding='utf-8')


if __name__=='__main__':main()
