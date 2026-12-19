## RC6.4.1 deployed to me.nexvary.com — 2026-12-18

The live version is `1.0.0-rc.6.41`. The previous verifier accepts two numeric RC components. Check version ordering against this installed identifier before choosing the next release number. Keep the three verification cards off both homepages. Keep the separate achievements tree and direct, accurate Arabic and English descriptions. Check page introductions as well as stored summaries for editorial attribution or generation notes. Preserve substantive research topics and accurate membership status.

Production checks passed on all 112 sitemap URLs with zero request failures and zero matches for the expanded wording checks. The earlier narrower check missed an owner attribution in the memberships introduction. All 24 focused page and language checks passed, including the absence of the three tile links, the achievements tree, and the IEEE non-member description. Health returned 200 and unauthenticated control access redirected. The releases directory canonicalized with 301 before returning 404. A direct request for the release ZIP returned 404. Temporary staging files and the maintenance directory were removed, the temporary key was revoked and deleted on both ends, and SSH was confirmed disabled. Corporate homepage returned 200. DNS and corporate files were unchanged.

The installed catalog validated the six signed distribution files against existing trust. An independent 503 maintenance root isolated the personal host. The encrypted off-host backup was decrypted, hash-checked and tested by extracting selected recovery entries. DPAPI recovery depends on the original Windows user profile. Full external disaster recovery was not exercised. The installed updater rehearsed the upgrade and restored RC6.4 before final application. All 17 tables matched expected fingerprints before and after, allowing for the recorded migration. No stock summaries qualified for replacement. Private media, authentication data, environment and trust matched. The public tree check covered 175 entries. Retain the pre-upgrade snapshot and encrypted backup. Interactive owner login, passkeys and SMTP were not retested on production.

---

## RC6.4.1 signed and qualified — 2026-12-18

The permanent Ed25519 publisher signed the exact candidate in [run 50298822668](https://github.com/nexvary/NEXVARY-Web-Platform/actions/runs/50298822668) after a clean inventory rebuild and owner-delegated protected review. [Signed distribution](https://github.com/nexvary/NEXVARY-Web-Platform/tree/70fdc9d703190ae83df43bdc7c158f32ede4c455/docs/personal-site/dist) `70fdc9d703190ae83df43bdc7c158f32ede4c455`, machine version `1.0.0-rc.6.41` from `1.0.0-rc.6.4`. Detached signature artifact 17228007845 SHA-256 `f16f48b9637758e9baba108f9ea1a40a99b4052214e6c3587716e3de79b2b7e2`, signature text SHA-256 `96abb9ee242fa60d51aa6466061303ea2d85b48e7a515e6282939e1daf010476`. Node crypto verified the signature against the original key and rejected a modified manifest. The signature fetched from GitHub matched. Do not re-sign or rebuild.

[Signed qualification 50302600733](https://github.com/nexvary/NEXVARY-Web-Platform/actions/runs/50302600733) passed on SQLite, MariaDB 11.4 and MySQL 8.4, including installation, real RC6.4 catalog, altered ZIP rejection, upgrade request, failure rollback, rehearsal, exact bilingual summary migration, retained custom edit, authentication and explicit restoration. First attempt 50302359168 encountered a transient MariaDB initialization socket. The test workflow now waits for the final server process on both engines. Signed files stayed unchanged.

Scope covers the three obsolete homepage verification tiles and direct bilingual identity descriptions. Preserve the separate achievement tree, accurate account roles, original trust and user edits. PR #86 stays draft. The live deployment record appears above.

---

## تم النشر الحي لـ RC6.3 — 18 ديسمبر 2026 (توقيت القاهرة)

**الإصدار 1.0.0-rc.6.3 يعمل على [me.nexvary.com](https://me.nexvary.com/).** انتهت مهمة النشر التي فوّض بها المالك صراحة على حساب cPanel المشترك، دون المساس بموقع الشركة أو DNS أو PR #86 أو main. لا تعِد الترقية أو البناء أو التوقيع أو التثبيت الأولي.

- تطابقت الملفات الستة مع التوزيع الموقّع وبصماته أدناه؛ تأكد الإصدار ومفتاح الثقة المثبّت على المضيف.
- نجحت الصيانة المعزولة (503 عند الأصل ومن الخارج) والنسخ الكامل خارج المضيف مشفّرًا بـ Windows CurrentUser DPAPI. المعرّف `RC6.2-pre-RC6.3-823f636a.tar.gz.dpapi`، بصمة الأرشيف قبل التشفير `823f636a76dfc54816b70df5b70a5784938a65b75f5dc6055e8e0fc1d3cdbbec`. نجح فك التشفير ومطابقة البصمة وفحص الاستخراج المحدد؛ النسخة مرتبطة بملف تعريف المالك ولم يُجرَ استرداد كارثة مستقل كامل منها.
- نجح اختبار الترقية والتراجع على المضيف الفعلي، واستعاد RC6.2 مع تطابق بصمات الجداول الـ17 والإعدادات والثقة. طُبّقت RC6.3 بتفويض CLI الصريح؛ بقيت لقطة ما قبل الترقية `snapshot-iiy9d2sy` وسُجل الترحيل الجديد؛ حُفظت جداول المصادقة والملفات والإعدادات.
- أُعيد جذر الموقع الأصلي. ظهرت 404 مؤقتًا في المسارات المعاد توجيهها بسبب صلاحيات ملفات الويب 0600؛ أُصلحت صلاحيات المجلدات العامة 0755 والملفات العامة 0644 وحدها دون تغيير المحتوى أو كشف الملفات الخاصة. راجع [DEPLOYMENT](DEPLOYMENT.md) قبل التحديث التالي.
- نجحت 15 استجابة HTTP (سبع صفحات باللغتين + الصحة)، وتوسيع فرع الأبحاث النووية، وحماية التحكم عن الضيوف وملف البيئة، واختفى صف الفهرس الوهمي من الكتالوج. موقع الشركة يعمل. لم تُختبر جلسة المالك المصادق عليها أو البريد الإنتاجي أو الأدلة الخارجية الناقصة.
- أُغلق SSH، وأُلغي تفويض المفتاح المؤقت وحُذف من الاستضافة والجهاز. أُزيلت الملفات المؤقتة واحتُفظ بالنسخة المشفرة واللقطة. نسبة القبول الشاملة السابقة 69/84 دون زيادة غير موثقة.

**الخطوة التالية:** مراجعة المحتوى من لوحة المالك وإتاحة الأدلة العامة المعتمدة للعضويات والمشاريع المتبقية؛ لا تُعد خطوات RC6.3 أدناه فهي مرجع تاريخي للإجراء الذي تم.

---

## سجل تسليم RC6.3 إلى المشغّل قبل النشر (مرجع تاريخي)

**الحالة** ما زال الإصدار الحي الموثّق 1.0.0-rc.6.2. انتهت أعمال تطوير وتأهيل 1.0.0-rc.6.3 وتوقيعه على GitHub. يقتصر العمل المتبقي على الترقية الحية وفحوص الاستضافة. لم تُستخدم لوحة الاستضافة أو بيانات دخولها المحفوظة في تجهيز هذا الإصدار. لا تُعِد البناء أو التوقيع أو اختبارات المختبر أو التثبيت الأولي، ولا تدمج #86. التعليمات التاريخية أسفل هذا القسم لا تتقدّم عليه.

### التسليم الموثوق

- استعمل [الملفات الستة المثبتة في GitHub](https://github.com/nexvary/NEXVARY-Web-Platform/tree/72fab607a0673db45a3626bf29355e2e8a0bdb47/docs/personal-site/dist) عند الالتزام `72fab607a0673db45a3626bf29355e2e8a0bdb47`. اختر فقط الملفات التي تبدأ بالاسم `NEXVARY-ME-1.0.0-rc.6.3` مع اللواحق `.zip` و`.zip.sha256` و`.json` و`.files.json` و`.sig` و`.pub`. استبعد ملفات استعادة البناء وكل المرشحات السابقة غير الموقّعة. لا تفك ZIP في مجلد الويب.
- شيفرة التشغيل `fa496070901ec5c5b017a27304801bd04184e803`، والمرشح النهائي `b54628714202b3084abd4985e90d750d6a31ee07`. تغيّر ملف سير التوقيع وحده في [#91](https://github.com/nexvary/NEXVARY-Web-Platform/pull/91). [التوقيع الدائم](https://github.com/nexvary/NEXVARY-Web-Platform/actions/runs/50229559137) و[تأهيل الترقية الموقّعة](https://github.com/nexvary/NEXVARY-Web-Platform/actions/runs/50230124579).
- بصمة ZIP بصيغة SHA-256 هي `e8e7f84fd08c65a2608a94dbaf6d77d7696aa13b161214fd19ef3096b3c92fc5`.
- بصمة البيان `4318f2c36ce8854b7f827a437635eb272d001bf19c06e952ea5f964001b9481e`. بصمة فهرس 8,563 ملفًا `8ac690c9aa3cb63b5809acf64e8f17b4da73716c116ead53d0a2927ebf70e35b`.
- بصمة مفتاح Ed25519 الدائم بعد فك ترميز hex هي `3e58f7436953d53594b7294ecc8b6cb249532eaf96eaab425b7cad3a78bc16d6`. لا تستبدل ملف الثقة المثبّت، حتى لو أُرفق مفتاح بالحزمة.

### خطوات المشغّل المخوّل

1. اقرأ القسم الأول من [DEPLOYMENT](DEPLOYMENT.md) بما فيه أوامر التشغيل والتراجع. تحقّق من الحساب الحالي والجذر الشخصي `$HOME/nexvary-me-installation` ومسار النطاق `public_html` والتطبيق الخاص `nexvary_me` وقاعدة البيانات المستقلة، وPHP 8.4 وPython 3.11 وأدوات MariaDB. اترك DNS وملفات الشركة وقاعدتها كما هي. لا تبحث عن بيانات دخول محفوظة.
2. انقل الملفات الستة إلى `me-releases` الخاص خارج الويب، والبيان أخيرًا، مع الاحتفاظ بالإصدارات السابقة. لا يسحب مركز التحديثات من GitHub تلقائيًا. قبل طلب التحديث افحص الملفات على المضيف من جذر التثبيت كما يلي، وتوقف عند أي اختلاف.

```bash
set -eu
cd "$HOME/nexvary-me-installation"
base=me-releases/NEXVARY-ME-1.0.0-rc.6.3
(cd me-releases && sha256sum -c NEXVARY-ME-1.0.0-rc.6.3.zip.sha256)
php -r '
require "nexvary_me/vendor/autoload.php";
$root=getcwd();
$base=$argv[1];
$pin=trim(file_get_contents("me-trust.pub"));
if(App\Support\PersonalRelease::VERSION!=="1.0.0-rc.6.2" ||
 hash("sha256",hex2bin($pin))!=="3e58f7436953d53594b7294ecc8b6cb249532eaf96eaab425b7cad3a78bc16d6" ||
 trim(file_get_contents($base.".pub"))!==$pin ||
 hash_file("sha256",$base.".json")!=="4318f2c36ce8854b7f827a437635eb272d001bf19c06e952ea5f964001b9481e") exit(1);
$v="1.0.0-rc.6.3";
$catalog=App\Support\PersonalRelease::catalog($root,$errors);
if(($catalog[$v]["sha256"]??null)!=="e8e7f84fd08c65a2608a94dbaf6d77d7696aa13b161214fd19ef3096b3c92fc5") exit(1);
echo "RC6.3 signature and catalog verified",PHP_EOL;
' "$base"
```

3. من مركز التحديثات في جلسة المالك اختر الإصدار المطابق واطلب التثبيت دون اتصال. قد يعرض RC6.2 صفًا مرفوضًا ينتهي بـ`.files` إلى جانب الإصدار الصحيح. هذه مشكلة عرض في النسخة القديمة. لا تحذف الفهرس. يجب أن يختفي الصف بعد الترقية. لا تتجاوز تحذيرات التوقيع أو التوافق أو البصمة.
4. سجّل جذر النطاق الأصلي. حوّل نطاق الموقع الشخصي وحده مؤقتًا إلى مجلد صيانة مستقل. تحقّق من استجابة 503 الفعلية عند الأصل ومن خارج الاستضافة مع تجاوز التخزين المؤقت. لم تنجح قيود IP في المحاولة السابقة. أوقف الكتابات والمهام الشخصية. خذ نسخة كاملة مشفّرة خارج المضيف، واختبر فكها واستعادتها المعزولة. سجّل بصمات الحسابات ومفاتيح المرور والإعدادات والمحتوى والوسائط محليًا دون طباعة الأسرار.
5. نفّذ إجراءات المضيف في DEPLOYMENT، بما فيها تجربة التراجع على بياناته ثم `apply requested --offline`. احفظ معرّف لقطة ما قبل التطبيق. لا تُنشئ طلبًا وهميًا ولا تُشغّل `personal:init` أو `personal:showcase` أو `migrate:fresh`. أداة التحديث تتولى ترحيل البيانات. يلزم مشغّل أوامر مخوّل بالإضافة إلى مدير الملفات.
6. تحقّق من النسخة والسجل والبيانات وتسجيل الدخول والاستضافة الخاصة، ثم أعد جذر النطاق الأصلي وافحص الصفحات باللغتين، الأخبار والعضويات وشجرة الإنجازات والمشروعات والمكتبة، مركز التحديثات وموقع الشركة. إن تعذرت المعاينة المعزولة فسجّل ذلك بدقة. عند أي خلل جوهري أعد الصيانة واستعد لقطة ما قبل التطبيق وفق DEPLOYMENT وتحقّق من RC6.2 قبل إعادة الفتح. بعد النجاح استأنف المهام، وأزل الوصول المؤقت وسجّل الدليل الجديد في AGENTS وHANDOFF دون أسرار.

---

## LIVE NEXVARY ME 1.0.0-rc.6.2 — 2026-12-18 Cairo time

**RC6.2 is deployed and publicly serving [me.nexvary.com](https://me.nexvary.com/).** This supersedes the production-pending checkpoint below. The owner authorized this upgrade, temporary SSH, and a temporary maintenance document root for the personal domain, with restoration of the original document root. Existing shared cPanel account retained; no changes to DNS, corporate files/database/settings, signatures, trust anchor, package bytes or PR #86 draft status.

- Exact signed distribution `ceb9c24054bc9669b3e29f85b08539b3e300ad85`; runtime source `cbb3774f744148ed543ea8ffda786f882373ac6d`. The ZIP, manifest and 8,500-file inventory matched the independently reviewed digests below. Original installed publisher pin verified; the RC6.1 catalog selected the signed RC6.2 target with the exact ZIP SHA-256.
- Host PHP 8.4.29, Python 3.11.18, MariaDB client and scoped personal installation confirmed. No personal cron entries/queue workers identified. Initial parent-directory IP gates did not block HTTP, so no migration was attempted then. With owner approval, cPanel temporarily pointed only the personal domain at a separate static maintenance directory. After propagation, cache-busted origin and public checks returned HTTP 503 for health, home and achievements. All backup and migration work ran while this independent gate was in effect.
- Full pre-upgrade SQL, private application including environment/storage, public files, signed releases, trust pin and vhost metadata archived. Archive SHA-256 `9a020696e46f2212acb9d2c536b3230106d035f5a13ac770c90de00b12c867f5`. Transferred over the pinned SSH host connection without displaying secrets; Windows CurrentUser DPAPI encryption and byte-identical decryption verified on the owner device. Encrypted backup retained under Documents/NEXVARY-ME-Access as `RC6.1-pre-RC6.2-f7a82669.tar.gz.dpapi` (81.78 MiB). DPAPI is profile-bound; maintain an independently portable encrypted recovery copy as a separate owner task. Transient plaintext backup and staging removed from server.
- Exact verified offline CLI rehearsal completed the catalog migration and restored RC6.1, matching the original owner authentication record fingerprint and environment digest; snapshot `snapshot-kkhq2e_r`. The owner-authorized explicit target command then applied RC6.2 (rather than fabricating a web studio request); pre-apply snapshot `snapshot-y64lxwzz` remains available. Migration `2026_12_18_000001_expand_personal_catalog` succeeded. Runtime constant is `1.0.0-rc.6.2`; selected user/passkey authentication record fingerprint and environment digest unchanged; one existing owner preserved. No reset, fresh install or reseeding.
- Original personal document root restored in cPanel. A temporary IP restriction in the restored document root did not enforce a separate private HTTP review (non-operator check returned 200), so do not claim private-only HTTP acceptance; offline qualification had passed and public smoke checks immediately followed. Original approved .htaccess restored exactly, temporary maintenance directory removed. Do not rely on these parent/inline IP directives for future isolation; use the verified independent maintenance document root and a separately proven private HTTP gate if required.
- Eight bilingual HTTPS routes passed with RTL/LTR checks: home and achievements in both languages, projects, publications, about and research. Public health and four rechecked public routes returned 200; corporate homepage returned 200. Guest studio returned 302 and .env returned 403. Actual grouped published catalog: 17 research works and 6 projects; FoodGuard, NetScan and Tower Guard visible. Browser interaction confirmed the nuclear research branch expands to linked research cards. MR remains a draft pending public evidence. Authenticated owner studio login, full visual parity, production mail and full external acceptance were not newly exercised; no revised aggregate percentage is claimed.
- Temporary SSH public key explicitly deauthorized and removed from cPanel (no remaining keys), SSH disabled and state confirmed after reload. Local temporary key pair removed. Previously trusted host pin and encrypted backup retained. Future maintenance requires owner-authorized temporary access; do not seek stored credentials.

No new release or signing work is required for RC6.2. Preserve `snapshot-y64lxwzz` and the encrypted backup; restore only with an authorized operation and verified recovery plan. Track the known inventory alias catalog bug for a later signed corrective release. No main merge of feature code.

---

## NEXVARY ME 1.0.0-rc.6.2 · signed candidate · production pending

This record supersedes the unsigned checkpoints and separate hosting proposals below. [PR #86](https://github.com/nexvary/NEXVARY-Web-Platform/pull/86) stays a draft. [PR #90](https://github.com/nexvary/NEXVARY-Web-Platform/pull/90) changed only the protected signing workflow and merged at `dd7ede0bf6e95d07c837cfd7f414d21379aacbea`. Keep the shared cPanel account and isolated personal vhost, DB user, storage, app key and trust pin. Do not change DNS or corporate settings.

| Evidence | Immutable reference |
|---|---|
| Runtime source | `cbb3774f744148ed543ea8ffda786f882373ac6d` |
| [Archive transfer](https://github.com/nexvary/NEXVARY-Web-Platform/actions/runs/50198995164) | `9fc3210a0ef2c82f7d34800bf5a47108023901f2` |
| [Protected signing](https://github.com/nexvary/NEXVARY-Web-Platform/actions/runs/50199663644) | `aa87dcdb12fe9e2700cf9e55ab3c6cb2e869ff48` |
| [Signed distribution](https://github.com/nexvary/NEXVARY-Web-Platform/tree/ceb9c24054bc9669b3e29f85b08539b3e300ad85/docs/personal-site/dist) | `ceb9c24054bc9669b3e29f85b08539b3e300ad85` |
| ZIP SHA-256 | `f2611c1c365d738c87a79a7cb78a1cb4a327c3fa9653dda240f7f3e52cc1f6e4` |
| Manifest SHA-256 | `c26e8bd47e37de7185601b52a0af9393f2c912466a30e0c1921b93c88a6bde73` |
| Inventory SHA-256, 8,500 files | `7610f892ef473280a3b740091c05a23714dadc4e24087216d608404c07790578` |
| Raw Ed25519 key SHA-256 | `3e58f7436953d53594b7294ecc8b6cb249532eaf96eaab425b7cad3a78bc16d6` |

The existing owner session requested and approved signing in personal-release-signing after the credential-free rebuild matched the inventory. The owner exception remains in force with admin bypass disabled. OpenSSL verified the detached signature and rejected a modified manifest. Do not regenerate keys, re-sign or replace the candidate. The recovery patch reconstructs only the ZIP. Restore the detached signature from the signed distribution. Preserve the independent trust pin and prior custody rules.

[Signed qualification 50200331630](https://github.com/nexvary/NEXVARY-Web-Platform/actions/runs/50200331630) passed on SQLite, MariaDB 11.4 and MySQL 8.4. The checks covered fresh installation, discovery by the actual RC6.1 catalog, altered ZIP rejection, simulated failure rollback, rehearsal, upgrade and explicit restore. Fixture checks included login records, passkeys, settings, media and editorial content. [Website audit 50199153341](https://github.com/nexvary/NEXVARY-Web-Platform/actions/runs/50199153341) passed. No new percentage is assigned.

Known catalog issue in RC6.1 and this build: the adjacent .files.json may appear as a rejected extra version. [First run 50200073077](https://github.com/nexvary/NEXVARY-Web-Platform/actions/runs/50200073077) failed because the test required an empty error list. The corrected assertion requires exactly one eligible signed target with the reviewed ZIP digest in the isolated fixture, and only the rejected inventory alias. No runtime or signed bytes changed. On a real installation keep previous releases and investigate unrelated errors. Filter inventory filenames before enumerating versions in the next release.

The last confirmed production installation remains RC6.1. HTTPS health reported personal mode, Arabic and English returned 200 with RTL/LTR, guest studio redirected and the previous founder wording remained visible. No live backup, migration or rollback was performed for this candidate. Next step requires the authorized hosting operator session. Verify the installed version before changing anything.


---

## Historical records · earlier checkpoints

## RC6.2 · catalog and release review

Resume from 42ddd47. The earlier unsigned build was reproduced byte-for-byte, then superseded by content and visual changes. Verify the source and exact candidate again before updating the workflow-only PR #90. PR #86 remains a draft. Only the protected owner session may sign. RC6.1 remains the last confirmed production version. Use the existing shared account, isolated root and encrypted backups. Keep all earlier custody, recovery and approval controls.

## RC6.2 development checkpoint · 2026-12-18

Personal branch only. RC6.1 remains the last verified signed release on the existing shared cPanel account. Earlier separate-account notes are historical. Keep the personal vhost, DB, storage and trust file isolated. Preserve PR #86 as a draft. No DNS or corporate changes.

Source changes include the bilingual founder identity, approved reactor and personal tughra, editable tree, six public project records and seventeen research works. Check collection.json alongside showcase.json. DataCite returned 24 records by ORCID identifier and 34 by Nexvary affiliation. Five further version DOIs were confirmed directly in the ten groups on ORCID 0009-0004-6718-2360. Keep one page per work, retain established URLs and distinguish language editions. Do not infer peer review or memberships. Existing site labels for MQ and RankForge do not authorize disclosing private repositories. MR remains private pending approved public evidence. FoodGuard, NetScan and Tower Guard screenshots come from the respective public nexvary repositories under docs/screenshots or docs/media. Company social links follow nexvary.com.

The migration adds missing entries, skips previous revisions and replaces the two exact obsolete founder defaults. Review custom titles and translations before deployment. Check backups of files, settings and DB, then rehearse from signed RC6.1 and exercise failure recovery and explicit rollback on SQLite, MariaDB and MySQL. The updater restores the full snapshot. Never use a destructive migration rollback to remove editorial content.

Release hold until the signed candidate passes qualification. Compare the RC6.1 raw Ed25519 public key SHA-256 3e58f7436953d53594b7294ecc8b6cb249532eaf96eaab425b7cad3a78bc16d6 against the independent trust record. Pin the candidate, source, manifest and signer in a separate workflow-only PR. Use personal-release-signing with the existing reviewer and branch controls. Verify the detached signature and tamper rejection independently, then check update discovery, HTTPS, both locales, owner access and runtime version. Never deploy an unsigned candidate.


---

# RC6.1 — اكتمل التأهيل الموقّع على المحركات الثلاثة (18 ديسمبر 2026)

نجح [التشغيل النهائي](https://github.com/nexvary/NEXVARY-Web-Platform/actions/runs/50173517930) على SQLite وMariaDB 11.4.14 وMySQL 8.4.13: تحقق التوقيع والبصمات والفهرس 8,479 ملفًا، والتثبيت النظيف والترقية من RC5، والتراجع إثر فشل مُحاكى والبروفة والتراجع الصريح مع حفظ البيانات. طابقت حزم Git الأصلية البصمات دون إعادة البناء. فشلت محاولتان لإعداد بيئة الفحص بسبب نقص مدقق PHP في sparse checkout ثم سباق بدء socket MySQL؛ صُححتا في سير الاختبار وحده. [التوقيع](dist/NEXVARY-ME-1.0.0-rc.6.1.sig) · [النتائج](ACCEPTANCE-MATRIX.md) · [البصمات](RELEASE-NOTES.md).

اختار المالك صراحة حساب cPanel مستقلًا يوم 18 ديسمبر 2026؛ لا تستخدم حساب الشركة المشترك ولا تُفعّل SSH فيه. النطاق الحالي يعمل عبر HTTPS ومجلده فارغ؛ SSH معطّل. يلزم إتاحة حساب cPanel مستقل مع جلسة المالك ومسار تشغيل PHP خاص وقاعدة منفصلة. لا ترسل أسرارًا. جهّز التثبيت الخاص وراجع التوافق والمحتوى والأمان والنسخ الاحتياطي والبريد، ثم اطلب موافقة فتح الموقع للعامة وتغييرات النطاق عند الحاجة. لا حاجة إلى توقيع جديد. لم يحدث شراء أو نشر أو تغيير DNS أو دمج #86. النسبة التاريخية 69/84 دون إعادة احتساب.

---

# استكمال RC6.1 — 18 ديسمبر 2026

نجح التأهيل والتوقيع في [التشغيل 50169203552](https://github.com/nexvary/NEXVARY-Web-Platform/actions/runs/50169203552). فوّض المالك اعتماد التوقيع وحده صراحة، وأُدخلت الموافقة من جلسته المخوّلة. نُزّل أثر التوقيع وفُحصت بصمته وتحقق OpenSSL من بيان الحزمة بالمفتاح الدائم المسجل، ورُفض البيان المعدّل. رُفع [التوقيع المنفصل](dist/NEXVARY-ME-1.0.0-rc.6.1.sig) في e7262074 ثم طابقته بعد الجلب. لا تعد التوقيع ولا تطلب المفاتيح. [البصمات](RELEASE-NOTES.md).

بقي التحقق المستقل من ZIP والفهرس بالكامل واختبار التثبيت والترقية والتراجع للحزمة الموقعة على المحركات الثلاثة. فحص الاستضافة: نطاق me.nexvary.com موجود وHTTPS يعمل ومجلده فارغ سوى cgi-bin؛ لوحة cPanel تخدم حساب الشركة نفسه، PHP 8.4 وMariaDB 11.4.14. لم تُغيّر إعدادات الاستضافة أو DNS. يُشترط حساب استضافة معزول ومسار تنفيذ خاص وقاعدة جديدة حسب DEPLOYMENT، ثم موافقة نشر حي مستقلة. تبقى #86 مسودة والقبول 69/84؛ لا تُرفع النسبة دون الأدلة.

---

# التأهيل المحمي للإصدار 1.0.0-rc.6.1

وافق المالك على دمج #89 وحده. نجح [تدقيق الموقع في المحاولة الثانية](https://github.com/nexvary/NEXVARY-Web-Platform/actions/runs/50165928949/job/154707075414) على الالتزام نفسه، بعد 404 من موقع الشركة الحي في لقطة المقارنة. دُمج الطلب عند b89d7e4 وزُومِن ملف التوقيع وحده عند 3ca4895. بقي #86 مسودة دون تغيير الحزمة أو التصميم أو DNS.

نجحت [مرحلة التأهيل](https://github.com/nexvary/NEXVARY-Web-Platform/actions/runs/50169203552/job/154712404632) وفحص الفهرس. توقفت [مرحلة التوقيع](https://github.com/nexvary/NEXVARY-Web-Platform/actions/runs/50169203552/job/154713108609) عند بوابة المالك. افحص حالة التشغيل قبل أي إجراء، ولا تُعِد تشغيله ما دام قائمًا. إذا ظل ينتظر المراجعة، يعتمد المالك بيئة personal-release-signing في GitHub. بعد النجاح تحقق من الأثر والتوقيع المستقل ثم اختبر الحزمة الموقعة وفق DEPLOYMENT وحدّث الأدلة. لا تكرّر طلب الموافقة على #89.

---

# تسليم 1.0.0-rc.6.1 للمراجعة

بدأ العمل عند 026b567. [طلب الموقع #86](https://github.com/nexvary/NEXVARY-Web-Platform/pull/86) مسودة. [طلب التوقيع #89](https://github.com/nexvary/NEXVARY-Web-Platform/pull/89) يغيّر ملف سير التوقيع وحده، وهو بانتظار مراجعة المالك. لا تدمج تلقائيًا. [الحزمة والبصمات](RELEASE-NOTES.md) · [الأدلة](ACCEPTANCE-MATRIX.md) · [الصور](screens/rc61).

- لا تُعِد التهيئة أو استيراد المحتوى الموجود. تعمل آلية المسودات الموثقة أدناه. جُرّب اختيار CX Cloud العام فعليًا من اللوحة وتعديل اللغتين والحالة والإصدار واللقطة ثم حفظ المسودة وإعادة فتحها. أعاد رابط الزائر 404. اختُبر عزل المستودعات الخاصة باستجابات محاكاة فقط.
- أضيف عارض الصور الكاملة والتكبير والتنقل بالأسهم. تستخدم روابط التذييل الحسابات العامة الموثقة ونتائج بحث Zenodo برقم ORCID عند غياب رابط حساب منشور. حقول المراجع التحريرية باقية. ظهر مرجع التقرير الأصلي مع DOI. منعت استجابة Zenodo برمز 403 التحقق من قوائم المصادر داخل الملفات، فلا تُضف مراجع بالتخمين.
- تأكدت حماية البيئة 31170702768 والمراجع الوحيد nexvary وتقييد الفرع وتعطيل التجاوز الإداري. بعد موافقة المالك ودمج سير العمل وحده، طابق الملف على الفرعين ثم نفّذ التأهيل المحمي وفق AGENTS.md. لا تستخدم مدقق RC5 المثبّت مع اللاحقة الجديدة. اتبع [دليل الترقية](DEPLOYMENT.md) للتحقق المستقل والتثبيت والتراجع على المحركات الثلاثة.

---

# تسليم RC6 للمراجعة المعزولة

استؤنف العمل من 56853d8 على feature/me-nexvary-personal-portfolio. يظل [طلب 86](https://github.com/nexvary/NEXVARY-Web-Platform/pull/86) مسودة. راجع [البصمات](RELEASE-NOTES.md) و[الاختبارات](ACCEPTANCE-MATRIX.md) و[التصميم](DESIGN-SPECIFICATION.md). لا نشر حي. الخطوة التالية للتوقيع موافقة المالك على طلب مستقل لتحديث قيود سير العمل ثم التحقق من تطابقه على الفرعين. تُستخدم البيئة الدائمة personal-release-signing ومراجعة المالك المعتمدة في AGENTS.md دون طلب مفاتيح أو إنشاء بدائل. لا يُستخدم تشغيل RC5 لتوقيع RC6.

## المحتوى والإدارة

- نفّذ `php artisan personal:init` للتهيئة المعتادة ثم `php artisan personal:showcase` لإظهار التشكيلة المعتمدة في بيئة المراجعة. الأمر الثاني يضيف مفاتيح غير موجودة ولا يعيد نشر مسودة قائمة. المسودات القديمة محفوظة بمفاتيح منفصلة. راجع التكرار قبل إظهار أي منها. لا تُضف بيانات العرض تلقائيًا أثناء الترقية.
- المشاريع ← عرض مستودعات GitHub ← اختيار المستودع ← استيراد مسودة. يُتحقق من nexvary على الخادم، ويُستخدم معرّف مشتق بمفتاح التطبيق لإعادة فتح السجل. يجلب الاستيراد العام الاسم والوصف والرابط وتاريخ الدفع. المستودع الخاص ينشئ عنوانًا محايدًا فقط. لا مزامنة تلقائية للملفات أو الإصدارات. أكمل النسختين وراجع الإصدار والحالة والروابط والغلاف والمعرض ثم اختر التمييز والترتيب والنشر. إعداد الوصول الاختياري في DEPLOYMENT.
- روجعت مستندات README وتعليمات المشاريع وسجلات التطوير المتاحة. يوثّق [CX Cloud](https://github.com/nexvary/NEXVARY-CX-Cloud/commit/316d1b457f0dfd54acafa6ee55a464b18c8c3663) تحديث 14.1. يعكس MQ-V5.2 مرحلة المختبر التجريبية. استُخدم اسم NEXVARY RankForge بتوجيه المالك ورقم حزمة المعاينة 1.8.0rc11 من بيان البناء الأحدث من README. لا تنشر ملفات أو روابط المستودعات الخاصة.
- المنشورات ← عنوان البطاقة وملخصها ← العنوان الكامل والملخص والمنهج والنتائج والمراجع ← تحديد المجال والترتيب والتمييز. تتقدم الأعمال المميزة على محاورها الاختيارية حتى ست بطاقات. للمحور عنوان وموضع وأيقونة ويرتبط بتقرير أصلي. أضف ملف PDF لكل لغة عند توفره. تتيح المكتبة البحث والتصفية والتصدير.
- ثلاثة تقارير بتاريخ 2026-11-25 لأحمد محمود مرتبطة بـ [ORCID](https://orcid.org/0009-0004-6718-2360) ومطابقة لسجلات DataCite [الليزر](https://api.datacite.org/dois/10.5281/zenodo.24525493) و[السلامة](https://api.datacite.org/dois/10.5281/zenodo.24524599) و[المياه](https://api.datacite.org/dois/10.5281/zenodo.24523856). الملخصات الإنجليزية من البيانات الأصلية برخصة CC BY 4.0. العناوين والملخصات العربية ترجمات تحريرية والحقول التفسيرية مستخلصة من الملخصات. لم تُراجع النصوص الكاملة ولم يُفترض تحكيمها. أعاد Zenodo API رمز 403. روابطه من DataCite والملفات الأصلية لدى Zenodo. بطاقات الخبرة إقرارات ذاتية.

---

# تسليم RC5 للتأهيل المعزول

[PR 86](https://github.com/nexvary/NEXVARY-Web-Platform/pull/86) مسودة على feature/me-nexvary-personal-portfolio. بدأ التأهيل من 00f30dd. مصدر التشغيل الحالي 9fd0e69b994344316b8e490cbb2fd69f68fd55b4 وملفات المرشح الجديد 964ace40886dcded955c43148037d78b883ac223؛ حُفظ المرشح السابق fedfc93 في تاريخ Git. لا نشر ولا تعديل DNS. راجع [الإصدار](RELEASE-NOTES.md) و[الدليل](DEPLOYMENT.md) و[المصفوفة](ACCEPTANCE-MATRIX.md) وAGENTS.md.

**القبول المحلي 69 من 84، أي 82.1% قبل التأهيل وبعده.** سبع مجموعات جزئية وثمانٍ معطلة. لا اعتماد للإصدار 1.0.0. لا تستخدم RC5 للترقية.

## بوابة التوقيع

**وافق المالك على هوية دائمة للتثبيتات الجديدة قبل الإطلاق.** وردت [إفادته المباشرة في AGENTS.md](../../AGENTS.md) بتاريخ 17 ديسمبر 2026. اكتمل جرد المصادر المتاحة دون العثور على مفتاح قابل للاسترداد. لا تُطلب الإفادة مجددًا. أُنشئت الهوية الدائمة في خزينة ME-ED25519-20261217-01 ونجح الاسترداد والتحدي المشفر. اجتازت الحزمة التوقيع المحمي في [التشغيل 50098888876](https://github.com/nexvary/NEXVARY-Web-Platform/actions/runs/50098888876) والتحقق المستقل تقنيًا بواسطة OpenSSL على جهاز المالك. ما زال التأهيل الفعلي لحزمة الترقية الموقعة مع التراجع معلقًا؛ لا نشر.

<a id="rc5-audit"></a>
## جرد التوقيع التاريخي قبل إنشاء الخزينة والبيئة في 2026-12-17 UTC

نقطة الفحص [2b65b76](https://github.com/nexvary/NEXVARY-Web-Platform/commit/2b65b768b6d13fd718cd3803717fe54399b0afa1). بقيت ملفات RC5 الخمسة مطابقة لكائنات Git في fedfc93. أُعيد حساب بصمتي البيان والمفتاح العام بعد فك الترميز السداسي فطابقتا [سجل الإصدار](RELEASE-NOTES.md). لم يُعَد بناء الحزمة.

- **الحفظ** — لم يُظهر فحص أسماء عناصر المشروع المباشرة في مواقع العمل والتنزيل الشائعة على الجهاز المتصل أثرًا مطابقًا. لم تُفحص محتويات شخصية أو أسرار. لا تتوفر جلسة متصفح محلي متصلة أو مراجع معتمدة لنظام التوقيع الأصلي أو خزينة المشروع أو نسخه غير المتصلة. قراءة أسماء أسرار Actions محجوبة (403). تظل قابلية استرداد كلتا الهويتين مجهولة.
- **التوزيع** — صفر GitHub Deployments، وPages غير مفعّلة، وصفر تشغيلات Coolify على الفرع الشخصي. من 32 سجل إصدار ظهر سجل شخصي واحد لمسودة RC1 الخاصة دون أصول مرفقة. لا أثر لـRC4 في أسماء مخرجات Actions المفحوصة. يظل تنزيل المستودع مباشرة، والتسليم اليدوي، وحسابات الاستضافة الخارجية وسجلات المستخدمين خارج نطاق هذا الإثبات. عدد المعتمدين على كل بصمة غير معلوم.
- **البيئة** — قائمة البيئات فارغة. سير التوقيع نشط بلا تشغيلات وملفه مطابق على الفرعين. رُفض طلب الإنشاء المحمي مجددًا برمز 403 وأكدت قراءة لاحقة خلو القائمة. لا يوجد حساب كتابة منفصل ظاهر لطلب التوقيع.
- **المفتاحان** — تطابق [سكربت 595e2ca](https://github.com/nexvary/NEXVARY-Web-Platform/blob/595e2ca/scripts/sign-personal.php) و[سكربت 577141f](https://github.com/nexvary/NEXVARY-Web-Platform/blob/577141f/scripts/sign-personal.php). ينشئ كل منهما الزوج في الذاكرة ويكتب البيان والتوقيع والمفتاح العام فقط ثم يمسح الزوج. لم يتوفر وصول إلى أنظمة التوقيع الأصلية أو سجلات الخزائن الخارجية أو وسائط النسخ الاحتياطية. لا توجد إفادة مستقلة من أمين توقيع.
- **تحقق مستقل** — أُعيد حساب البصمتين من المفتاحين العامين عند 845a608 وf42b37d. نجح التحقق باستخدام Ed25519 من كل بيان أصلي، ورُفض لكل منهما إلحاق مسافة بالبيان وإعادة استخدام توقيعه على بيان RC5.
- **الاستئناف** — طُلب تحديد أمين التوقيع ونظام التوقيع المعزول وخزينة الاسترداد وحساب الطلب مع إتاحة إدارة البيئة في طلب واحد. اتبع [إجراءات الاسترداد والتوقيع](DEPLOYMENT.md) بعد تحديدها. لم تتغير حزم RC4 أو RC5. أي اعتماد قائم يظهر لاحقًا يتطلب قرار ترحيل مستقل.

## أدلة محلية

- نجحت 27 حالة و684 تحققًا لكل محرك في tests/personal على SQLite وMariaDB 11.8.9 وMySQL 8.4.13، و90 حالة و21,407 تحققًا للشركة. نجحت فحوص البناء والأنواع وlint والأمن وmanifest والتنسيق المحدد. شملت الحالات الصلاحيات وعزل المضيف والملفات الخاصة والبحث في 2,000 سجل. تبقى تكلفة المسح والذاكرة في الشاشات التي تعرض مجموعات كاملة.
- نجح تثبيت ZIP المعزول على Debian وMariaDB. انتقل tests/personal/upgrade.sh من حزمة RC4 الفعلية إلى نسخة اختبار معدّلة مختلفة البصمة بتوقيع اختباري معزول على المحركات الثلاثة. نجح وضع الصيانة وحقن الفشل والاستعادة والتراجع وفحص البيانات والحساب ومفتاح المرور والوسائط والإعدادات. رفض المدقق مرشح RC5 الفعلي دون توقيع ورفض الموقّع غياب المفتاح.
- بعد الدورة الرئيسية عولج تجاوز عرض 390 عند التكبير إلى 200%. اختلف me.css وحده ضمن 8,462 ملفًا. أُعيد اختبار التثبيت ونسخة ترقية SQLite والوصول و[Lighthouse](lighthouse.json). تطابقت ملفات ZIP والبصمة والبيان والفهرس والمفتاح العام بايتًا ببايت بعد جلب مستقل من GitHub.
- نجح تسجيل مفتاح مرور افتراضي والدخول به والمعاينة وثلاثة أحجام للمحرر و20 حالة عرض عامة. نجحت ثماني حالات axe باللغتين والمظهرين وعرضين واختبارات اللمس ولوحة المفاتيح وشجرة الوصول. استُخرج نص ملفي PDF من صفحتين لكل لغة وفُكّ رمزا QR من الصفحة الثانية وأعاد الرابطان المحليان HTTP 200. بقيت العينات خاصة.
- نجح DOI عبر Crossref وORCID بعشرة سجلات وDataCite لمرجع Zenodo. أعاد الاتصال المباشر بـZenodo رمز 403. اقتصر البريد على خادم محلي. لا إثبات لتسليم خارجي أو cPanel أو قارئ شاشة فعلي أو مطابقة بصرية بالأصول الأصلية أو اعتماد لغوي شامل. بقية أدلة المحتوى والهوية وقيود CI موضحة في المصفوفة.

## تحديث مسار التوقيع الدائم — 2026-12-17

- البيئة `personal-release-signing` (31170702768)، مراجعة المالك `nexvary` وحده بتفويض صريح، منع التجاوز الإداري وتقييد الفرع. تم ربط السر عبر CLI دون عرضه. لا ادعاء بمراجع مستقل بشريًا؛ الفصل هنا بين مرحلتي التأهيل والتوقيع والتحقق بأداة أخرى.
- دمج PR #88 لملف التشغيل وحده. فشلت محاولة 50098617684 عند فحص نسب مرشح الحزمة قبل الوصول للسر؛ جُمعت الالتزامات دون إعادة كتابة التاريخ في a5a5817. نجح التشغيل 50098888876: التأهيل، مطابقة إعادة البناء والتوقيع. مخرج التوقيع 17137473240، بصمة ملف المخرج e20341010eb7b11acc9d253591b02507acf957c88d0635448dde9ed7e169e64d.
- تحقق OpenSSL من التوقيع باستخدام المفتاح المستقل المحفوظ في الخزينة، ورفض بيانًا مسبوقًا/ملحوقًا بتغيير (مسافة ملحقة) ومفتاح RC4 النهائي. لا تثبيت أو ترقية إنتاجية. النسخة الاحتياطية المشفرة جُرّبت محليًا، لكن لم يُثبت فصلها جغرافيًا. لا رفع صوري للقبول: 69/84. ما زال اختبار تثبيت وترقية وتراجع الحزمة الموقعة نفسها والتأهيل الخارجي معلقًا.
