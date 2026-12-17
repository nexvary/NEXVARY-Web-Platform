# تسليم RC4

انطلق العمل من 510a895 على [الفرع الشخصي](https://github.com/nexvary/NEXVARY-Web-Platform/tree/feature/me-nexvary-personal-portfolio). [طلب السحب 86](https://github.com/nexvary/NEXVARY-Web-Platform/pull/86) مسودة. لم يحدث دمج أو نشر. مصدر التشغيل 577141f والحزمة النهائية f42b37d. استخدم ملفات التوقيع من هذا الإصدار معًا.

[الحزمة والتوقيع](RELEASE-NOTES.md) · [التركيب والتحديث](DEPLOYMENT.md) · [الصور والقياسات](DESIGN-SPECIFICATION.md) · [القبول](ACCEPTANCE-MATRIX.md)

## الحالة

ارتفع القبول المحلي الموثق من 51 إلى 69 من أصل 84 مجموعة، أي 82.1%. اكتملت 18 من المجموعات الـ25 المتبقية جزئيًا في RC3، وتبقى سبع جزئية وثمانٍ معطّلة. الوصول إلى 90% يتطلب توثيق سبع مجموعات إضافية. النسخة للتقييم المعزول.

- أضيفت تصنيفات الإنجازات وحقول المشاركة والمكان وإثبات الدور ومرفقات المشاريع والفيديو، وترتيب عناصر المقدمة وإخفاؤها والمظهر النهاري وأزرار الترتيب. بقيت السجلات غير المعتمدة خاصة.
- خمسة قوالب خاصة للإقامة الذهبية والمواهب والباحثين ورواد الأعمال والوظائف. يختار المالك السجلات المنشورة في كل لغة. جرى تصدير عشر عينات من صفحتين لكل عينة وفك ترميز رابط التحقق لسجل اختبار. لا يوجد اعتماد مستقل للوثائق.
- أصبحت تصفية البحث وقائمة المنشورات داخل قاعدة البيانات مع 20 نتيجة في الصفحة. اختُبرت 2,000 عينة. لا يزال البحث النصي يفحص الحقول، وتعرض لوحة الإدارة مجموعات كاملة.
- مركز التحديثات يعرض الإصدار والسجل ويقبل طلب المالك للإصدار الموقّع المتوافق فقط. التطبيق الفعلي منفصل عن الويب. اتبع دليل التثبيت لتثبيت مفتاح الثقة وإيقاف حركة الزيارات قبل التبديل.

## أدلة التأهيل

| الفحص | النتيجة |
|---|---|
| Laravel | 26 اختبارًا و624 تحققًا لكل من SQLite وMariaDB 11.8.9 وMySQL Community 8.4.13. نجحت اختبارات الشركة التسعون و21407 تحققات |
| الحزمة | تثبيت نظيف على MariaDB. نجحت ترقية RC3 والتراجع الصريح ومحاكاة فشل بناء ذاكرة القوالب واستعادة بصمات الحسابات والوسائط والمفتاح وسجل مفتاح المرور على المحركات الثلاثة |
| المتصفح | 20 توليفة عرض ولغة. معاينة بثلاثة عروض، شبكة من أربعة مشاريع تجريبية، سحب ونسخ وبحث وفيديو، ومعاينة لمسية ولوحة مفاتيح. نجحت إعادة اختبار WebAuthn بعد انتظار حد الطلبات وربط الاختبار بمفتاح جديد |
| الأمان | رفض الطلب بلا CSRF برمز 419، ورفض النطاق الآخر برمز 421. نجح استبدال رموز الاسترداد والاختبار الافتراضي لمفتاح المرور. البريد عبر مستقبل محلي فقط |
| الفحوص | نجح البناء وESLint والأنواع والبوابة الأمنية وملف التعريف وتنسيق الملفات الشخصية. بقيت ملفات التنسيق القديمة دون تعديل. منع قيد فوترة GitHub بدء Actions |
| [Lighthouse](lighthouse.json) | أداء الهاتف 93 للإنجليزية و96 للعربية مقابل 95 و94 سابقًا. الإتاحة وأفضل الممارسات وSEO تساوي 100 للغتين. قياس محلي فردي لكل لغة |

أُعيد بناء الأرشيف بعد تكبير أهداف لمس اللغة. أثبتت مقارنة محتويات كل الملفات أن التغيير الوحيد داخل الأرشيف كان me.css. تكرر تثبيت MariaDB وترقية SQLite واختبار التراجع للحزمة النهائية. لا تتضمن الحزمة أدوات الاختبار أو بياناتها.

## الأولويات المتبقية

راجع نصوص الحالات النادرة والواجهات المترجمة وتقنيات القراءة المساعدة على أجهزة فعلية. يلزم أصل الصورة والشعار للمطابقة، وأدلة المالك للوثائق والملفات الشخصية، وصندوق بريد معتمد للتسليم الفعلي. أعاد Zenodo المباشر 403، ويبقى الاستيراد البديل من DataCite متاحًا للمراجعة. لا تُغيّر حالة PR ولا تنشر.

## Focused reproduction

Use AGENTS.md and an isolated checkout. Run the personal suite only against disposable databases with ME_TEST_SMTP=1 and a local test sink at 127.0.0.1:2527. Never point RefreshDatabase at an installation. For upgrade.sh pass the RC3 ZIP and the RC4 dist directory. It creates a temporary SQLite installation by default. For MariaDB or MySQL supply a fresh empty rc4_upgrade-prefixed database with local Unix socket and dedicated grants. The test requires a local client and dump tool. Destroy disposable fixtures securely after review.

Use the loopback TLS router scripts/audit-router.php and isolated QA database with an ephemeral owner@example.test. The visual, accessibility, builder and WebAuthn scripts target https://localhost:8444. Run accessibility.cjs again with LIGHT_MODE=1. For rc4.cjs use a separate local SQLite file named rc4-fixture.sqlite, APP_URL=https://localhost:8445, personal:init and tests/personal/fixture.php. Supply LOCAL_OWNER_PASSWORD, CHROMIUM and TEST_VIDEO pointing to a harmless rc4.mp4. Never deploy these fixtures. Use the ten PDF outputs privately. Test the login after the throttle window if running many authenticated flows.
