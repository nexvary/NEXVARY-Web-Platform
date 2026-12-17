# تسليم RC3 للموقع الشخصي

[فرع العمل](https://github.com/nexvary/NEXVARY-Web-Platform/tree/feature/me-nexvary-personal-portfolio) · [طلب السحب المسودة 86](https://github.com/nexvary/NEXVARY-Web-Platform/pull/86) · [الحزمة](dist/NEXVARY-ME-1.0.0-rc.3.zip) · [البصمة](dist/NEXVARY-ME-1.0.0-rc.3.zip.sha256) · [التثبيت والتحديث](DEPLOYMENT.md)

النسخة صالحة للتقييم المعزول. جميع التغييرات على فرع العمل نفسه. بقي main عند 7cbe9b7. لا دمج أو نشر أو تغيير في DNS أو حسابات الإنتاج. شيفرة التشغيل عند 19679b0 والحزمة عند 00226b5. يشمل سجل الفرع بعد ذلك أدوات الاختبار والتقرير. تحل هذه التعليمات محل تسليم RC1.

## ما اكتمل

- تعرض [الرئيسية الإنجليزية](screens/en-1536.png) و[العربية](screens/ar-1536.png) أقسام الهوية والسيرة والمجالات والتواصل. تتوفر [نسخة الهاتف الإنجليزية](screens/en-390.png) و[العربية](screens/ar-390.png) وصورتا الإدارة [بالإنجليزية](screens/admin-en.png) و[بالعربية](screens/admin-ar.png). تعرض [مقارنة التصميم](DESIGN-SPECIFICATION.md) فرق موضع أقصاه 4 بكسلات عن تقديرات سبعة أقسام. الختم والمختبر والبطاقات غير المنشورة تختلف عن المرجع.
- يحرر المالك المحتوى والترجمة والقوائم والظهور والصور وبيانات البحث ومحركات البحث. يمكن معاينة التعديلات قبل الحفظ، وترتيب المعرض، وإدارة خصوصية الملفات، واستعادة الإصدارات، ومراجعة المسودات والمراسلات والإحصاءات المجمعة. صلاحية المساهم مقتصرة على تقديم المسودات.
- يدعم التحقق تاريخ الانتهاء والإلغاء ومنع اختلاف الحالة والتواريخ بين اللغتين. تدعم ملفات التقديم الخاصة تصدير PDF باللغتين من محطة موثوقة. التحقق من سلامة المستند لا يثبت صحة الادعاء.
- التثبيت الجديد يحتوي على عشر مسودات للمشروعات واثنتي عشرة للحسابات وخمسة ملفات تقديم خاصة. لم تُنشر معرّفات أو مشاريع أو أبحاث تلقائيًا. بيانات الاختبار ونتائج الاستيراد خارج الحزمة.

## الأدلة المحلية

| الفحص | النتيجة |
|---|---|
| الموقع الشخصي | نجح 20 اختبارًا و304 تحققات على SQLite، وتكررت النتيجة على MariaDB 11.8.9 |
| اختبارات الشركة | نجح 90 اختبارًا و21407 تحققات |
| متصفح الشركة | نجحت 80 حالة من 82 في التشغيل الأول. أخفق فحص تباين وظهر خطأ 500 مع غياب ملف Vite أثناء إعادة البناء. نجحت الحالتان عند إعادتهما بعد اكتمال البناء |
| متصفح الموقع الشخصي | 20 توليفة لغة وشاشة. معاينة متزامنة بثلاثة عروض. تسجيل مفتاح مرور افتراضي والدخول به. نجح اختبار رمز المصادقة والاسترداد |
| الإتاحة | لم يرصد axe مخالفات ضمن القواعد المختارة في أربعة فحوص للرئيسية. لم يتجاوز عرض الصفحة نافذة العرض في تجربة تكبير CSS إلى 200% |
| التقديم | صفحتان A4 لكل لغة في عينة البحرين. فك ترميز QR برمجيًا ومطابقة رابط كل نسخة. بقيت ملفات الاختبار خاصة |
| الاستعادة | تطابقت بصمة البيانات في قاعدتي MariaDB قبل الاستعادة وبعدها. احتفظت ترقية نسخة RC1 على SQLite ببصمة المحتوى. نجح اختبار استعادة الأرشيف المشفر |
| الحزمة | تثبيت نظيف ومفتاح جديد و15 ترحيلًا وإعادة تشغيل بلا ترحيلات معلّقة. نجح فحص النطاق والجلسة واللغتين والصحة. تطابقت بصمة نسخة مستقلة من GitHub |
| الأداء | سجّل Lighthouse على الهاتف أداء 95 للإنجليزية و94 للعربية بعد تقليص الخطين من نحو 805 إلى 79 كيلوبايت. قبل التحسين كان الأداء 84 و89 على الترتيب. سجلت الإتاحة وأفضل الممارسات وSEO درجة 100 لكل لغة. [البيانات](lighthouse.json) |
| فحوص الشيفرة | نجح البناء وفحص الأنواع وESLint وبوابة الأمان وملف تعريف المشروع. أبلغ البناء عن حجم بعض الحزم وأبلغت البوابة عن علامة debug في إعداد CI. نجح تنسيق الملفات الشخصية المفحوصة. بقي 45 ملفًا في resources بلا تغيير عن 7cbe9b7 تخالف تنسيق المستودع |
| GitHub Actions | منع الحساب تشغيل الوظائف بسبب المدفوعات أو حد الإنفاق. لم يُستخدم هذا العائق لتجاوز الفحوص المحلية أو تعديل إعدادات الحساب |

## قرار القبول والخطوة التالية

توثق [مصفوفة القبول](ACCEPTANCE-MATRIX.md) تحقق 51 مجموعة من 84 بنسبة 60.7% مقابل 35 في RC1. سبع مجموعات منفذة بأدلة جزئية، و18 قيد الاستكمال، وثمانٍ متعذرة. لا تمثل النسبة تقديرًا لساعات العمل.

1. راجع [جرد المحتوى](CONTENT-INVENTORY.md) والأدوار وحقوق الصور والوثائق قبل إتاحة أي سجل. طابق الأصلين مع التصميم عند إتاحة ملفيهما. لا تضع بيانات تجريبية في الفراغات.
2. استكمل تدقيق تحرير الفئات المتخصصة، والتنسيقات الخاصة بكل برنامج، والنصوص المتبقية، واختبار الوسائط والسحب وقارئات الشاشة والأحجام الكبيرة. ما زال البحث يحمّل السجلات في الذاكرة والتحديث يدويًا.
3. كرّر فحص البريد مع صندوق معتمد وراجع الاسترداد ومفاتيح المرور الفعلية والسجلات على استضافة معزولة. لم يُختبر Oracle MySQL أو cPanel فعليًا. اختبر الرجوع الكامل مع ملفات الوسائط والمفاتيح. أعد تشغيل CI عند رفع القيد. لا تدمج ولا تنشر دون موافقة صريحة.

## Reproduce

Use a disposable checkout with .env.example, a generated APP_KEY and an isolated SQLite database. Never run fixtures against user data. Run commands separately for each mode.

```sh
composer install
npm ci
npm run lint:check
npm run format:check
npm run types:check
npm run security:gate
npm run manifest:validate
npm run build
NEXVARY_SITE_MODE=corporate php artisan test
NEXVARY_SITE_MODE=personal php artisan test tests/personal
```

For corporate browser QA follow .github/workflows/ci.yml with its disposable admin fixture, scripts/audit-router.php and loopback TLS proxy. Local checks used system Chromium with the existing two viewport profiles. For personal QA set APP_URL=https://localhost:8444, APP_ENV=local, NEXVARY_SITE_MODE=personal and CACHE_STORE=file. Run migrate and personal:init on the separate test DB. Serve public with scripts/audit-router.php behind a loopback TLS proxy on 8444. Run `CHROMIUM=/usr/bin/chromium node tests/personal/visual.cjs`. To exercise the owner path use an ephemeral owner@example.test on that DB and provide LOCAL_OWNER_PASSWORD via the process environment, never in source. CHECK_FOLIO=1 additionally expects a draft bahrain portfolio with a published record such as me.areas.ai selected for both languages and an artifacts directory. It writes private PDF test artifacts outside tracked docs.

For Lighthouse use version 13.9.0 with the default mobile profile and Chromium against loopback HTTP port 3000 on each home query, lang=en and lang=ar. These are individual lab runs. A production benchmark requires real hosting.

## RC2 · metadata and mail
The public ORCID person endpoint returned Ahmed Mahmoud, Nexvary founder and nexvary.com. The works endpoint returned ten DOI records. No second ResearcherID was present. Run personal:research-drafts on a personal database only to stage missing matching reports, never publish. A direct Zenodo API request returned 403 here. DataCite provided the DOI records. Crossref, ORCID and the DataCite path were exercised with real requests. For SMTP QA set ME_TEST_SMTP=1 only with a disposable loopback listener at 127.0.0.1:2527. The local sink confirmed the recipient and body. No external message was sent.

## RC2 · owner security
Added verified owner controls for contributor accounts, authenticator enrollment, recovery, passkeys, session revocation and encrypted downloads. Contributors may submit drafts only. Run tests/personal/webauthn.cjs on the disposable HTTPS harness with LOCAL_OWNER_PASSWORD. Virtual CTAP2 enrollment and login passed, including a fresh login. The MariaDB import produced ten research drafts and zero published research entries.

## RC2 · media
Private WebP crops, resize and focus controls, metadata edits, revocation, ordered project galleries and guarded deletion now ship in the editor. Linked records block revocation, and historical references also block deletion. All database tests ran with a local SMTP fixture.

## RC2 · homepage, translation and analytics
Run migrations on the personal database before serving this change. The personal_views table counts guest page requests per locale and day, excluding searches, without viewer identifiers. Use the homepage record to reorder and rename menus and sections, choose lighting, select imagery and change SEO. A separate authenticated preview endpoint requires a locale and cannot save changes. tests/personal/builder.cjs verified 1536, 768 and 390 px previews, automatic refresh after edits and the unchanged guest-facing home. The translation report measures presence across populated fields, not linguistic accuracy.

## RC3 · repeatable checks

Run the browser checks after the Vite build has finished. Rebuilding in place can remove the manifest during a request. On the disposable HTTPS harness described above, with CHROMIUM pointing at the test browser, run the following from the source checkout. Only use LOCAL_OWNER_PASSWORD for the local test account.

```sh
node tests/personal/accessibility.cjs
node tests/personal/builder.cjs
node tests/personal/webauthn.cjs
CHECK_FOLIO=1 node tests/personal/visual.cjs
node scripts/export-personal.cjs bahrain --local-test
```

The last RC3 build contains two renamed Latin subsets under the existing SIL OFL. Both fonts use WOFF2. Each Lighthouse language score comes from one post-optimization run. Hosting, cache, hardware and traffic can change those scores.
