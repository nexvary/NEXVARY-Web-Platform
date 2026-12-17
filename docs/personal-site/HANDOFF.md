1. Based on main 7cbe9b7. Default route signatures compared locally. Personal runtime opts out of corporate front end, deployment API and updater. Never reuse corporate storage or credentials. No deployment authorized.
2. Catalog and owner operations use existing content_blocks, ResearchPublication, contact_requests, local disk and admin audit. Run personal:init once on a dedicated migrated DB. Editor and public templates follow in the next change. GitHub update artifact upload encountered account storage quota.
3. Public Blade pages and responsive styles added. Measured reference excluding browser chrome at 1536 × 808. Lab and four field illustrations generated, reactor cutout derived from inline reference. Corporate seal reused. Empty states intentional.
4. Owner editor and local-only Playwright harness implemented. Use scripts/audit-router.php with a loopback TLS proxy and a disposable database. File cache avoids a missing Laravel cache table on fresh installs. Six personal tests passed locally. Keep all new project/ID drafts unpublished pending evidence.
5. Added personal-only revision migration for bilingual document sizes, encrypted editorial snapshot, recovery and reproducible split bundle script. Tests include restore into empty tables and refusal to overwrite. Deployment remains blocked pending staging validation and explicit approval.
6. Added drag ordering and bulk draft/archive, public-asset validation, preview windows, thumbnails, media use lookup, printable cover/contents and additional translations. Rebuild the bundle after these changes. Keep the RC private.

## سجل التسليم والتشغيل

النسخة المرشحة RC1 مخصصة للتقييم المعزول. مصدر التشغيل 4a2137f. [طلب السحب](https://github.com/nexvary/NEXVARY-Web-Platform/pull/86) ما زال مسودة. [الحزمة والبصمة](https://github.com/nexvary/NEXVARY-Web-Platform/tree/f64d49be8dff0da30d9f52a1b5805d27aaa8ce94) في فرع تسليم خاص مستقل. لا يوجد تغيير على main أو DNS أو بيئة الإنتاج.

- التغطية الموثقة 35 من 84 مجموعة قبول، أي 41.7%. توجد 20 مجموعة منفذة لم يكتمل اختبارها و20 قيد التنفيذ و9 معطلة. راجع [المصفوفة](ACCEPTANCE-MATRIX.md).
- [الاختبار البصري](DESIGN-SPECIFICATION.md) يتضمن صور المتصفح الفعلية. قورنت القياسات بالمشهد الظاهر في المحادثة. لا توجد مقارنة بكسلية خام.
- Composer وnpm ci وlint:check وtypes:check وmanifest:validate وsecurity:gate وbuild نجحت محليًا. تحذير البوابة يتعلق بعلامة debug في ملف CI. أخفق format:check في 46 ملفًا لم يتغير أي منها عن 7cbe9b7. لم نعد تنسيق ملفات الشركة غير المرتبطة.
- اختبارات الشركة 90 ناجحة و21407 تحققات. اختبارات الوضع الشخصي 8 ناجحة و85 تحققًا. في تشغيل المتصفح الأول للموقع الرسمي نجحت 76 حالة وتعذرت حالتا دخول عبر HTTP وتُخطيت أربع دون بيانات مالك. أُعيد تشغيل ملفات الدخول والإدارة والتحويلات عبر HTTPS مع بيئة اختبار مؤقتة. نجحت الحالات الثماني بما فيها الست المتبقية. لا يوجد تشغيل واحد أخضر لكامل المجموعة عبر GitHub.
- نجح فحص المتصفح الشخصي في 20 توليفة لغة وشاشة، مع اختبار الدخول وصور الإدارة وتوليد نسختين PDF تجريبيتين. أظهر pdfinfo صفحتين للملف الإنجليزي. فحص QR في المتصفح تحقق من وجود SVG دون مسح الرمز بجهاز. نتيجة Lighthouse المحلية قبل تعديلات القياس الأخيرة في [ملف النتائج](lighthouse.json). الأداء 97 للإنجليزية و93 للعربية والباقي 100 لكل منهما.
- منع GitHub بدء عمليات CI الأخيرة بسبب الفوترة أو سقف الإنفاق، وسبق أن تعذر رفع ملفات Actions بسبب حصة التخزين. رفض uploads.github.com طلب رفع مرفقات مسودة الإصدار. مسودة الإصدار تحيل إلى فرع الحزمة، وتم التحقق من البصمة بعد إعادة تنزيل الفرع.
- الأولويات المتبقية هي اختبار MySQL والاستضافة والاستعادة الكاملة والمصادقة المتقدمة، ومراجعة المحتوى ومصدر صورة المفاعل، واستكمال الترجمة وإدارة القوائم والوسائط والأذونات والتخصيص، ثم اختبار SMTP والاستيراد الفعلي والمقارنة البكسلية. لا تعتبر أي معرفات أو مشروعات أو أبحاث منشورة قبل مراجعتها.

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
Added verified owner controls for contributor accounts, authenticator enrollment, recovery, passkeys, session revocation and encrypted downloads. Contributors may submit drafts only. Run tests/personal/webauthn.cjs on the disposable HTTPS harness with LOCAL_OWNER_PASSWORD. Virtual CTAP2 enrollment and login passed, and the 12-test suite passed 126 assertions. The MariaDB import produced ten research drafts and zero published research entries.

## RC2 · media
Private WebP crops, resize and focus controls, metadata edits, revocation, ordered project galleries and guarded deletion now ship in the editor. Linked records block revocation, and historical references also block deletion. MariaDB 11.8.9 on a local Unix socket passed 13 tests and 143 assertions with the local SMTP fixture.

## RC2 · homepage, translation and analytics
Run migrations on the personal database before serving this change. The personal_views table counts guest page requests per locale and day, excluding searches, without viewer identifiers. Use the homepage record to reorder and rename menus and sections, choose lighting, select imagery and change SEO. A separate authenticated preview endpoint requires a locale and cannot save changes. tests/personal/builder.cjs verified a 390 px preview, automatic refresh after edits and the unchanged guest-facing home. The translation report measures presence across populated fields, not linguistic accuracy.
