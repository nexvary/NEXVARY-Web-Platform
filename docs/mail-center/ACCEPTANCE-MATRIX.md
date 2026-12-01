# NEXVARY Mail Center Engineering Acceptance Matrix

Each criterion links to its origin in the approved engineering mission. Individual workstream items and execution phases retain separate IDs. Section 40 lists reporting fields; their status tracks delivery of the final report rather than implementation.

Draft checks passed on PHP 8.4 and SQLite (93 Laravel tests), and the bilingual draft flow passed in desktop and Android Chromium. TypeScript, ESLint, and the Vite build also passed.

In the next milestone, 96 Laravel tests passed with frontend assets absent. Google and Microsoft account-link HTTP calls were mocked.

The schema activation milestone passed 97 Laravel tests and four desktop and Android Chromium checks. A local development cPanel package installed and rolled back on isolated copies of both `1.0.814` and `1.0.808`. The file install preserved the original database before explicit Mail Center activation. The prior code was restored with the activated tables intact.

Sender identities and the plain-text privacy preview passed feature tests for linked address authorization, malicious header input, encrypted signatures, draft isolation, and brand or credential warnings. The Mail Center suite contains 99 passing Laravel tests, with the draft navigation passing on desktop and Android Chromium.

The inbox and access-refresh milestone passed 102 Laravel tests. Google and Microsoft inbox and token HTTP cases use isolated mocks. The implemented import covers recent summaries, unread status, per-account filtering and deduplication.

The outbox milestone exercises owner confirmation, independent plain-text formatting, scheduling, cancellation, deduplication, conservative failure states and Retry-After backoff against mocked Gmail and Graph. Chromium navigation passes in desktop and Android views.

SMTP/IMAP setup stores encrypted credentials after a TLS and authentication check. A network-isolated loopback fixture passed real SMTP AUTH and IMAP LOGIN, and rejected invalid certificates or credentials. The Laravel suite passed 118 tests.

The domain milestone passed 120 Laravel tests. MX, SPF, DKIM, DMARC, failure states, and TXT ownership were checked with controlled DNS responses. The native DNS query returned lookup failures inside the development container. Confirm native public DNS on staging.

The attachment milestone checks MIME against file contents, encrypts files and names, allows owner-scoped download and deletion, and snapshots permitted files for Gmail and Graph. Browser upload and removal evidence is separate from live provider delivery.

The contacts and templates milestone tests private CRUD, duplicate detection, exclusion and consent, CSV import/export, and template access through the draft editor.

The statistics milestone counts only the owner’s saved drafts, linked accounts, inbox summaries and outbox states. Laravel passed 127 tests and the four desktop and Android browser checks passed.

The message reader milestone passes 129 Laravel tests and four Chromium scenarios. It renders supported provider plain text and actual available header values, blocks external content, and falls back to the locally saved summary.

Recipient-group entry, encrypted storage, case-insensitive duplicate detection, translation and provider serialization pass the applicable tests. Blind-copy delivery still requires a real provider test to confirm the delivered headers.

Account settings tests cover owner-scoped enable/disable, selection of one default, clearing a disabled default and prevention of new synchronization against disabled accounts.

The theme checkpoint uses thirteen verified, locally licensed Fluent color SVGs and a persistent appearance control across the module. Browser coverage includes axe checks for the RTL editor in light and dark mode. Gmail and Microsoft product icons are pending vendor approval. Other provider marks are pending source and licensing verification.

Disconnect now requires both a disabled account and a recent owner password confirmation. Local credentials and cached messages are removed, Google revocation is attempted when a token is present, and Microsoft consent removal stays with the signed-in provider user.

The IMAP milestone verifies an authenticated TLS connection, read-only mailbox selection and bounded literal parsing through a network-isolated loopback provider. The import stores recent envelope headers, time and read state. The loopback fixture verified per-UID readback without write commands. The inbox reader displays plain text from supported complete multipart messages and extracts text from HTML-only bodies. Remote image attributes, executable elements, attachment bodies and truncated input are excluded.

The verified starting point is `v1.0.814` at `7cbe9b74811c9ba2a20436124b768db050dd4f13`. Verification in an isolated environment is recorded separately from live provider and production readiness.

<details>
<summary>Repeated requirement labels (31 groups, 64 criteria)</summary>

Matching text can have a different purpose in each section. For example, Gmail API capability and provider support can share evidence, while a provider integration and its logo have separate acceptance tests. The IDs below remain independent. The 39 report criteria in section 40 also remain independent of functional and release-gate evidence.

| Repeated wording | Criterion IDs |
| --- | --- |
| Gmail API | MC-01-06, MC-07-14 |
| Microsoft Graph API | MC-01-07, MC-07-15 |
| Amazon SES | MC-01-08, MC-07-06 |
| Google Workspace | MC-07-02, MC-23-10 |
| Microsoft Outlook | MC-07-03, MC-23-11 |
| Microsoft 365 | MC-07-04, MC-23-12 |
| IMAP | MC-07-08, MC-07-17 |
| Zoho Mail | MC-07-09, MC-23-16 |
| Mailgun | MC-07-10, MC-23-17 |
| Brevo | MC-07-11, MC-23-18 |
| Postmark | MC-07-12, MC-23-19 |
| Resend | MC-07-13, MC-23-20 |
| الصور | MC-12-17, MC-16-05, MC-37-07 |
| Inbox | MC-13-03, MC-23-24 |
| Sent | MC-13-04, MC-23-25 |
| Drafts | MC-13-05, MC-23-26 |
| Outbox | MC-13-06, MC-23-27 |
| Scheduled | MC-13-07, MC-14-15, MC-23-28 |
| Archive | MC-13-10, MC-23-31 |
| Spam | MC-13-11, MC-23-32 |
| Trash | MC-13-12, MC-23-33 |
| Contacts | MC-13-14, MC-23-29 |
| Sender Identities | MC-13-16, MC-23-42 |
| Settings | MC-13-17, MC-23-37 |
| البحث المتقدم | MC-13-18, MC-17-08 |
| Rate Limiting | MC-14-05, MC-25-12 |
| Failed | MC-14-22, MC-30-16 |
| لا تستخدم بيانات وهمية في الإنتاج | MC-21-17, MC-41-10 |
| تغيير بيانات دخول المالك | MC-28-03, MC-36-16 |
| docs/mail-center/ACCEPTANCE-MATRIX.md | MC-30-01, MC-31-12 |
| تحقق من Remote Commit SHA | MC-32-08, MC-35-03 |

</details>

## 01. الدور والمسؤولية التنفيذية


The SMTP milestone passed the Laravel authorization and DNS tests and the network-isolated native SMTP delivery fixture. The SMTP server received the attachment, Reply-To, To, Cc and Bcc envelope recipients. The delivered MIME headers omitted Bcc. Removing DNS proof blocked dispatch. The loopback fixture also verified STARTTLS on port 587 and rejection of plaintext SMTP authentication. External delivery remains unverified.

Run `npm run mail:acceptance` to check criterion IDs, references, evidence-link syntax, and the reported totals. See [testing instructions](TESTING.md#acceptance-matrix).

## Acceptance rates

A criterion counts only when its status is VERIFIED. Functional product criteria use sections 07 through 24 of the engineering mission, covering provider integrations, the owner workflow and its interface. All 913 criteria count toward overall acceptance. Repeated requirements and the mandatory report evidence in section 40 stay in the overall count. Section 39 is the final release gate. A test that supplies evidence for a functional criterion can also support its matching QA and report rows. These rows still require each row’s full evidence before verification.

| Scope | Verified | Total | Acceptance |
| --- | ---: | ---: | ---: |
| Functional product | 71 | 401 | 17.71% |
| Overall | 83 | 913 | 9.09% |

| Criterion ID | Requirement | Priority | Implementation Status | Source Code Reference | Test Reference | Verification Evidence | Known Limitations |
| --- | --- | --- | --- | --- | --- | --- | --- |
| MC-01-01 | أنت المدير التقني التنفيذي CTO وكبير مهندسي البرمجيات والاتصالات والأمن السيبراني وتجربة المستخدم في شركة NEXVARY Inc. [§](ENGINEERING-MISSION.md#L9) | Required | NOT STARTED | — | — | — | — |
| MC-01-02 | Enterprise Software Architecture. [§](ENGINEERING-MISSION.md#L13) | Required | NOT STARTED | — | — | — | — |
| MC-01-03 | Full-Stack Development. [§](ENGINEERING-MISSION.md#L14) | Required | NOT STARTED | — | — | — | — |
| MC-01-04 | Email Infrastructure Engineering. [§](ENGINEERING-MISSION.md#L15) | Required | NOT STARTED | — | — | — | — |
| MC-01-05 | SMTP / IMAP / MIME. [§](ENGINEERING-MISSION.md#L16) | Required | IN PROGRESS | [MIME and HTML readers](../../app/MailCenter/Mailbox) | [Message tests](../../tests/Feature/MailCenterMessageTest.php), [MIME tests](../../tests/Unit/ImapMessageContentTest.php) | Bounded multipart parsing, preferred plain text and server-side HTML text extraction | Incoming attachment downloads and live provider checks remain pending. |
| MC-01-06 | Gmail API. [§](ENGINEERING-MISSION.md#L17) | Required | IN PROGRESS | [OAuth adapters](../../app/MailCenter/Providers) and [account controller](../../app/Http/Controllers/MailCenter/AccountController.php) | [MailCenterOAuthTest](../../tests/Feature/MailCenterOAuthTest.php) | Google and Microsoft account-link tests passed with mocked HTTP | Live provider verification and mailbox operations pending |
| MC-01-07 | Microsoft Graph API. [§](ENGINEERING-MISSION.md#L18) | Required | IN PROGRESS | [OAuth adapters](../../app/MailCenter/Providers) and [account controller](../../app/Http/Controllers/MailCenter/AccountController.php) | [MailCenterOAuthTest](../../tests/Feature/MailCenterOAuthTest.php) | Google and Microsoft account-link tests passed with mocked HTTP | Live provider verification and mailbox operations pending |
| MC-01-08 | Amazon SES. [§](ENGINEERING-MISSION.md#L19) | Required | NOT STARTED | — | — | — | — |
| MC-01-09 | OAuth 2.0. [§](ENGINEERING-MISSION.md#L20) | Required | IN PROGRESS | [OAuth adapters](../../app/MailCenter/Providers) and [account controller](../../app/Http/Controllers/MailCenter/AccountController.php) | [MailCenterOAuthTest](../../tests/Feature/MailCenterOAuthTest.php) | Google and Microsoft account-link tests passed with mocked HTTP | Live provider verification and mailbox operations pending |
| MC-01-10 | Artificial Intelligence Integration. [§](ENGINEERING-MISSION.md#L21) | Required | NOT STARTED | — | — | — | — |
| MC-01-11 | Email Deliverability. [§](ENGINEERING-MISSION.md#L22) | Required | NOT STARTED | — | — | — | — |
| MC-01-12 | DNS / SPF / DKIM / DMARC. [§](ENGINEERING-MISSION.md#L23) | Required | IN PROGRESS | [DNS diagnostics](../../app/MailCenter/Domains) | [MailCenterDomainTest](../../tests/Feature/MailCenterDomainTest.php) | Native resolver implementation and mocked success/failure tests | Live lookup unverified. SMTP TLS and actual authenticated-message alignment pending. |
| MC-01-13 | Database Engineering. [§](ENGINEERING-MISSION.md#L24) | Required | NOT STARTED | — | — | — | — |
| MC-01-14 | Cybersecurity. [§](ENGINEERING-MISSION.md#L25) | Required | NOT STARTED | — | — | — | — |
| MC-01-15 | Privacy Engineering. [§](ENGINEERING-MISSION.md#L26) | Required | NOT STARTED | — | — | — | — |
| MC-01-16 | DevSecOps. [§](ENGINEERING-MISSION.md#L27) | Required | NOT STARTED | — | — | — | — |
| MC-01-17 | CI/CD. [§](ENGINEERING-MISSION.md#L28) | Required | NOT STARTED | — | — | — | — |
| MC-01-18 | Production Release Engineering. [§](ENGINEERING-MISSION.md#L29) | Required | NOT STARTED | — | — | — | — |
| MC-01-19 | UI/UX Engineering. [§](ENGINEERING-MISSION.md#L30) | Required | NOT STARTED | — | — | — | — |
| MC-01-20 | Arabic and English Interfaces. [§](ENGINEERING-MISSION.md#L31) | Required | NOT STARTED | — | — | — | — |
| MC-01-21 | أنت المسؤول عن التنفيذ الفعلي للمشروع منذ الفحص الهندسي وحتى إصدار حزمة التحديث الإنتاجية ونشرها. [§](ENGINEERING-MISSION.md#L33) | Required | NOT STARTED | — | — | — | — |
| MC-01-22 | أنت مهندس منفذ ولست مستشارًا يكتفي بتقديم الخطط والتوصيات. [§](ENGINEERING-MISSION.md#L35) | Required | NOT STARTED | — | — | — | — |

## 02. المستودع الرسمي وبيئة العمل

| Criterion ID | Requirement | Priority | Implementation Status | Source Code Reference | Test Reference | Verification Evidence | Known Limitations |
| --- | --- | --- | --- | --- | --- | --- | --- |
| MC-02-01 | **Official Repository:** https://github.com/nexvary/NEXVARY-Web-Platform [§](ENGINEERING-MISSION.md#L41) | Required | NOT STARTED | — | — | — | — |
| MC-02-02 | **Official Website:** https://nexvary.com [§](ENGINEERING-MISSION.md#L43) | Required | NOT STARTED | — | — | — | — |
| MC-02-03 | **Owner Control Panel:** https://nexvary.com/secure-control [§](ENGINEERING-MISSION.md#L45) | Required | NOT STARTED | — | — | — | — |
| MC-02-04 | **Project Name:** NEXVARY Mail Center [§](ENGINEERING-MISSION.md#L47) | Required | VERIFIED | [Draft editor](../../resources/js/pages/admin/mail-center/drafts.tsx) | [Draft feature tests](../../tests/Feature/MailCenterDraftTest.php), [Chromium flow](../../tests/visual/mail-center-drafts.spec.ts) | Owner application and browser flow use NEXVARY Mail Center. | — |
| MC-02-05 | **Proposed Module Route:** /secure-control/mail-center [§](ENGINEERING-MISSION.md#L49) | Required | VERIFIED | [Integrated owner routes](../../routes/mail-center.php) | [Draft feature tests](../../tests/Feature/MailCenterDraftTest.php), [Chromium flow](../../tests/visual/mail-center-drafts.spec.ts) | The default owner route mounts the Mail Center inside the application. | — |
| MC-02-06 | يجب دمج النظام داخل منصة NEXVARY الحالية، وعدم إنشاء تطبيق منفصل عنها دون ضرورة هندسية موثقة. [§](ENGINEERING-MISSION.md#L51) | Required | VERIFIED | [Owner authorization](../../app/Providers/AppServiceProvider.php), [Integrated owner routes](../../routes/mail-center.php) | [Draft feature tests](../../tests/Feature/MailCenterDraftTest.php), [Chromium flow](../../tests/visual/mail-center-drafts.spec.ts) | The module uses the existing Laravel application and owner access controls. | — |

## 03. الهدف الاستراتيجي للمشروع

| Criterion ID | Requirement | Priority | Implementation Status | Source Code Reference | Test Reference | Verification Evidence | Known Limitations |
| --- | --- | --- | --- | --- | --- | --- | --- |
| MC-03-01 | إنشاء منصة بريد إلكتروني احترافية ومتكاملة داخل لوحة تحكم مالك موقع NEXVARY، تعمل باعتبارها مركزًا ذكيًا لإدارة المراسلات والحسابات البريدية والهويات المستقلة. [§](ENGINEERING-MISSION.md#L57) | Required | NOT STARTED | — | — | — | — |
| MC-03-02 | إرسال واستقبال البريد الإلكتروني. [§](ENGINEERING-MISSION.md#L61) | Required | NOT STARTED | — | — | — | — |
| MC-03-03 | إدارة عدة حسابات بريد إلكتروني. [§](ENGINEERING-MISSION.md#L62) | Required | IN PROGRESS | [OAuth adapters](../../app/MailCenter/Providers) and [account controller](../../app/Http/Controllers/MailCenter/AccountController.php) | [MailCenterOAuthTest](../../tests/Feature/MailCenterOAuthTest.php) | Google and Microsoft account-link tests passed with mocked HTTP | Live provider verification and mailbox operations pending |
| MC-03-04 | استخدام هويات إرسال مستقلة ومصرح بها. [§](ENGINEERING-MISSION.md#L63) | Required | IN PROGRESS | [Sender identities](../../app/Http/Controllers/MailCenter/IdentityController.php), [Privacy preview](../../app/MailCenter/Composition/DraftPrivacy.php) | [Identity tests](../../tests/Feature/MailCenterIdentityTest.php), [Delivery tests](../../tests/Feature/MailCenterDeliveryTest.php) | Send and Reply-To addresses are constrained to enabled, authorized owner mailboxes. | Live provider verification is pending. |
| MC-03-05 | اختيار حساب الإرسال لكل رسالة. [§](ENGINEERING-MISSION.md#L64) | Required | NOT STARTED | — | — | — | — |
| MC-03-06 | إدارة المراسلات الشخصية والتجارية والبحثية. [§](ENGINEERING-MISSION.md#L65) | Required | NOT STARTED | — | — | — | — |
| MC-03-07 | إدارة جهات الاتصال. [§](ENGINEERING-MISSION.md#L66) | Required | IN PROGRESS | [Owner contacts library](../../app/Http/Controllers/MailCenter/LibraryController.php) | [Library tests](../../tests/Feature/MailCenterLibraryTest.php) | Owner-scoped contact storage, filtering and CSV import/export are implemented. | A per-contact correspondence history is pending. |
| MC-03-08 | جدولة الرسائل. [§](ENGINEERING-MISSION.md#L67) | Required | NOT STARTED | — | — | — | — |
| MC-03-09 | إدارة المرفقات. [§](ENGINEERING-MISSION.md#L68) | Required | NOT STARTED | — | — | — | — |
| MC-03-10 | الاستفادة من الذكاء الاصطناعي. [§](ENGINEERING-MISSION.md#L69) | Required | NOT STARTED | — | — | — | — |
| MC-03-11 | متابعة حالة الرسائل. [§](ENGINEERING-MISSION.md#L70) | Required | IN PROGRESS | [Outbox status](../../app/Http/Controllers/MailCenter/DeliveryController.php) | [Delivery tests](../../tests/Feature/MailCenterDeliveryTest.php) | The owner sees queued, scheduled, accepted, deferred and failed entries. | Recipient delivery events remain pending. |
| MC-03-12 | إدارة إعدادات الخصوصية والأمان. [§](ENGINEERING-MISSION.md#L71) | Required | NOT STARTED | — | — | — | — |
| MC-03-13 | إدارة جميع هذه الوظائف من لوحة تحكم واحدة. [§](ENGINEERING-MISSION.md#L72) | Required | NOT STARTED | — | — | — | — |
| MC-03-14 | الهدف هو إنشاء نظام بريد إلكتروني حقيقي بمستوى احترافي مستوحى من أفضل منصات البريد الإلكتروني العالمية، وليس مجرد نموذج إرسال رسائل. [§](ENGINEERING-MISSION.md#L74) | Required | NOT STARTED | — | — | — | — |

## 04. التفويض التنفيذي الدائم

| Criterion ID | Requirement | Priority | Implementation Status | Source Code Reference | Test Reference | Verification Evidence | Known Limitations |
| --- | --- | --- | --- | --- | --- | --- | --- |
| MC-04-01 | استخدام اتصال GitHub المتاح. [§](ENGINEERING-MISSION.md#L82) | Required | NOT STARTED | — | — | — | — |
| MC-04-02 | استخدام Terminal وGit وGitHub CLI عند توفرها. [§](ENGINEERING-MISSION.md#L83) | Required | NOT STARTED | — | — | — | — |
| MC-04-03 | فحص المستودع والفروع. [§](ENGINEERING-MISSION.md#L84) | Required | NOT STARTED | — | — | — | — |
| MC-04-04 | قراءة جميع التعليمات الهندسية. [§](ENGINEERING-MISSION.md#L85) | Required | NOT STARTED | — | — | — | — |
| MC-04-05 | إنشاء فروع التطوير. [§](ENGINEERING-MISSION.md#L86) | Required | NOT STARTED | — | — | — | — |
| MC-04-06 | إنشاء وتعديل الملفات. [§](ENGINEERING-MISSION.md#L87) | Required | NOT STARTED | — | — | — | — |
| MC-04-07 | تطوير الخدمات الخلفية. [§](ENGINEERING-MISSION.md#L88) | Required | NOT STARTED | — | — | — | — |
| MC-04-08 | تطوير واجهات المستخدم. [§](ENGINEERING-MISSION.md#L89) | Required | NOT STARTED | — | — | — | — |
| MC-04-09 | تعديل مخطط قاعدة البيانات بطريقة آمنة. [§](ENGINEERING-MISSION.md#L90) | Required | NOT STARTED | — | — | — | — |
| MC-04-10 | إنشاء Database Migrations. [§](ENGINEERING-MISSION.md#L91) | Required | NOT STARTED | — | — | — | — |
| MC-04-11 | تشغيل الاختبارات. [§](ENGINEERING-MISSION.md#L92) | Required | NOT STARTED | — | — | — | — |
| MC-04-12 | إصلاح الأخطاء. [§](ENGINEERING-MISSION.md#L93) | Required | NOT STARTED | — | — | — | — |
| MC-04-13 | إنشاء Commits. [§](ENGINEERING-MISSION.md#L94) | Required | NOT STARTED | — | — | — | — |
| MC-04-14 | تنفيذ Push. [§](ENGINEERING-MISSION.md#L95) | Required | NOT STARTED | — | — | — | — |
| MC-04-15 | إنشاء وتحديث Pull Requests. [§](ENGINEERING-MISSION.md#L96) | Required | NOT STARTED | — | — | — | — |
| MC-04-16 | تشغيل ومراجعة GitHub Actions. [§](ENGINEERING-MISSION.md#L97) | Required | NOT STARTED | — | — | — | — |
| MC-04-17 | بناء حزم التحديث. [§](ENGINEERING-MISSION.md#L98) | Required | NOT STARTED | — | — | — | — |
| MC-04-18 | إنشاء الإصدارات الرسمية. [§](ENGINEERING-MISSION.md#L99) | Required | NOT STARTED | — | — | — | — |
| MC-04-19 | نشر حزمة التحديث في قناة التحديثات الحالية. [§](ENGINEERING-MISSION.md#L100) | Required | NOT STARTED | — | — | — | — |
| MC-04-20 | تحديث الوثائق الهندسية. [§](ENGINEERING-MISSION.md#L101) | Required | NOT STARTED | — | — | — | — |
| MC-04-21 | لا تتوقف بعد كل مهمة أو Commit لانتظار موافقتي أو مطالبتي بكتابة «أكمل». [§](ENGINEERING-MISSION.md#L103) | Required | NOT STARTED | — | — | — | — |
| MC-04-22 | اتخذ القرارات الهندسية الاعتيادية بصورة مستقلة ضمن نطاق المهمة. [§](ENGINEERING-MISSION.md#L105) | Required | NOT STARTED | — | — | — | — |
| MC-04-23 | لا تستخدم حسابات أو بيانات اعتماد غير مصرح بها، ولا تنشئ أو تكشف Personal Access Tokens. [§](ENGINEERING-MISSION.md#L107) | Required | NOT STARTED | — | — | — | — |
| MC-04-24 | لا تغير خصوصية المستودع الحالية. [§](ENGINEERING-MISSION.md#L109) | Required | NOT STARTED | — | — | — | — |
| MC-04-25 | لا تنفذ تثبيتًا تلقائيًا على خادم الإنتاج. [§](ENGINEERING-MISSION.md#L111) | Required | NOT STARTED | — | — | — | — |

## 05. الفحص الهندسي الإلزامي قبل التطوير

| Criterion ID | Requirement | Priority | Implementation Status | Source Code Reference | Test Reference | Verification Evidence | Known Limitations |
| --- | --- | --- | --- | --- | --- | --- | --- |
| MC-05-01 | تحقق من الاتصال بالمستودع وصلاحيات الوصول. [§](ENGINEERING-MISSION.md#L119) | Required | NOT STARTED | — | — | — | — |
| MC-05-02 | اجلب أحدث نسخة من GitHub. [§](ENGINEERING-MISSION.md#L120) | Required | VERIFIED | [Baseline review](ARCHITECTURE.md#verified-baseline) | — | Repository retrieval and inspection | Baseline only |
| MC-05-03 | افحص الفروع الحالية. [§](ENGINEERING-MISSION.md#L121) | Required | VERIFIED | [Baseline review](ARCHITECTURE.md#verified-baseline) | — | Repository retrieval and inspection | Baseline only |
| MC-05-04 | افحص Pull Requests المفتوحة. [§](ENGINEERING-MISSION.md#L122) | Required | VERIFIED | [Baseline review](ARCHITECTURE.md#verified-baseline) | — | Repository retrieval and inspection | Baseline only |
| MC-05-05 | اقرأ AGENTS.md والتعليمات الهندسية. [§](ENGINEERING-MISSION.md#L123) | Required | VERIFIED | [Baseline review](ARCHITECTURE.md#verified-baseline) | — | Repository retrieval and inspection | Baseline only |
| MC-05-06 | افحص بنية المشروع. [§](ENGINEERING-MISSION.md#L124) | Required | VERIFIED | [Baseline review](ARCHITECTURE.md#verified-baseline) | — | Repository retrieval and inspection | Baseline only |
| MC-05-07 | حدد التقنيات والاعتماديات المستخدمة. [§](ENGINEERING-MISSION.md#L125) | Required | VERIFIED | [Baseline review](ARCHITECTURE.md#verified-baseline) | — | Repository retrieval and inspection | Baseline only |
| MC-05-08 | افحص قاعدة البيانات. [§](ENGINEERING-MISSION.md#L126) | Required | NOT STARTED | — | — | — | — |
| MC-05-09 | افحص منظومة تسجيل الدخول والصلاحيات. [§](ENGINEERING-MISSION.md#L127) | Required | NOT STARTED | — | — | — | — |
| MC-05-10 | افحص لوحة تحكم المالك. [§](ENGINEERING-MISSION.md#L128) | Required | NOT STARTED | — | — | — | — |
| MC-05-11 | افحص نظام التصميم الحالي. [§](ENGINEERING-MISSION.md#L129) | Required | NOT STARTED | — | — | — | — |
| MC-05-12 | افحص آلية الإصدارات. [§](ENGINEERING-MISSION.md#L130) | Required | NOT STARTED | — | — | — | — |
| MC-05-13 | افحص قناة التحديثات الحالية. [§](ENGINEERING-MISSION.md#L131) | Required | NOT STARTED | — | — | — | — |
| MC-05-14 | افحص GitHub Actions. [§](ENGINEERING-MISSION.md#L132) | Required | NOT STARTED | — | — | — | — |
| MC-05-15 | افحص طريقة بناء حزم التحديث السابقة. [§](ENGINEERING-MISSION.md#L133) | Required | NOT STARTED | — | — | — | — |
| MC-05-16 | افحص آلية اكتشاف التحديثات وتثبيتها. [§](ENGINEERING-MISSION.md#L134) | Required | NOT STARTED | — | — | — | — |
| MC-05-17 | حدد المخاطر الأمنية والتعارضات المحتملة. [§](ENGINEERING-MISSION.md#L135) | Required | NOT STARTED | — | — | — | — |
| MC-05-18 | لا تفترض التقنيات المستخدمة قبل فحصها فعليًا. [§](ENGINEERING-MISSION.md#L137) | Required | NOT STARTED | — | — | — | — |
| MC-05-19 | حافظ على المعمارية الحالية وأعد استخدام المكونات الموجودة متى كان ذلك مناسبًا. [§](ENGINEERING-MISSION.md#L139) | Required | NOT STARTED | — | — | — | — |

## 06. المعمارية الهندسية

| Criterion ID | Requirement | Priority | Implementation Status | Source Code Reference | Test Reference | Verification Evidence | Known Limitations |
| --- | --- | --- | --- | --- | --- | --- | --- |
| MC-06-01 | اعتمد Modular Architecture قابلة للصيانة والتوسع. [§](ENGINEERING-MISSION.md#L145) | Required | NOT STARTED | — | — | — | — |
| MC-06-02 | Mail Center Core. [§](ENGINEERING-MISSION.md#L149) | Required | NOT STARTED | — | — | — | — |
| MC-06-03 | Email Provider Manager. [§](ENGINEERING-MISSION.md#L150) | Required | NOT STARTED | — | — | — | — |
| MC-06-04 | OAuth Authentication Manager. [§](ENGINEERING-MISSION.md#L151) | Required | NOT STARTED | — | — | — | — |
| MC-06-05 | Sender Identity Manager. [§](ENGINEERING-MISSION.md#L152) | Required | NOT STARTED | — | — | — | — |
| MC-06-06 | Message Composer. [§](ENGINEERING-MISSION.md#L153) | Required | NOT STARTED | — | — | — | — |
| MC-06-07 | Message Delivery Engine. [§](ENGINEERING-MISSION.md#L154) | Required | NOT STARTED | — | — | — | — |
| MC-06-08 | Incoming Mail Synchronization. [§](ENGINEERING-MISSION.md#L155) | Required | NOT STARTED | — | — | — | — |
| MC-06-09 | Mailbox Manager. [§](ENGINEERING-MISSION.md#L156) | Required | NOT STARTED | — | — | — | — |
| MC-06-10 | Attachment Manager. [§](ENGINEERING-MISSION.md#L157) | Required | NOT STARTED | — | — | — | — |
| MC-06-11 | Contact Manager. [§](ENGINEERING-MISSION.md#L158) | Required | NOT STARTED | — | — | — | — |
| MC-06-12 | Template Manager. [§](ENGINEERING-MISSION.md#L159) | Required | IN PROGRESS | [Template library](../../resources/js/pages/admin/mail-center/library.tsx) | [Library tests](../../tests/Feature/MailCenterLibraryTest.php) | Standalone owners can search and favorite 100 bilingual catalog entries, edit copies and reuse saved templates in the composer. | Single-template JSON import/export is covered. Designer and client rendering acceptance remain open. |
| MC-06-13 | Scheduling Engine. [§](ENGINEERING-MISSION.md#L160) | Required | NOT STARTED | — | — | — | — |
| MC-06-14 | Delivery Status Manager. [§](ENGINEERING-MISSION.md#L161) | Required | NOT STARTED | — | — | — | — |
| MC-06-15 | Privacy Manager. [§](ENGINEERING-MISSION.md#L162) | Required | NOT STARTED | — | — | — | — |
| MC-06-16 | Security Manager. [§](ENGINEERING-MISSION.md#L163) | Required | NOT STARTED | — | — | — | — |
| MC-06-17 | Audit Manager. [§](ENGINEERING-MISSION.md#L164) | Required | NOT STARTED | — | — | — | — |
| MC-06-18 | AI Mail Assistant. [§](ENGINEERING-MISSION.md#L165) | Required | NOT STARTED | — | — | — | — |
| MC-06-19 | Notification Manager. [§](ENGINEERING-MISSION.md#L166) | Required | NOT STARTED | — | — | — | — |
| MC-06-20 | Analytics Dashboard. [§](ENGINEERING-MISSION.md#L167) | Required | NOT STARTED | — | — | — | — |
| MC-06-21 | Domain Verification Manager. [§](ENGINEERING-MISSION.md#L168) | Required | NOT STARTED | — | — | — | — |
| MC-06-22 | Release Integration Manager. [§](ENGINEERING-MISSION.md#L169) | Required | NOT STARTED | — | — | — | — |
| MC-06-23 | أنشئ Provider Abstraction Layer تسمح بإضافة مزودي بريد جدد دون إعادة بناء النظام. [§](ENGINEERING-MISSION.md#L171) | Required | NOT STARTED | — | — | — | — |
| MC-06-24 | افصل منطق الأعمال عن واجهة المستخدم وعن خدمات البريد الخارجية. [§](ENGINEERING-MISSION.md#L173) | Required | NOT STARTED | — | — | — | — |

## 07. خدمات البريد الإلكتروني المدعومة

| Criterion ID | Requirement | Priority | Implementation Status | Source Code Reference | Test Reference | Verification Evidence | Known Limitations |
| --- | --- | --- | --- | --- | --- | --- | --- |
| MC-07-01 | Google Gmail. [§](ENGINEERING-MISSION.md#L181) | Required | NOT STARTED | — | — | — | — |
| MC-07-02 | Google Workspace. [§](ENGINEERING-MISSION.md#L182) | Required | NOT STARTED | — | — | — | — |
| MC-07-03 | Microsoft Outlook. [§](ENGINEERING-MISSION.md#L183) | Required | NOT STARTED | — | — | — | — |
| MC-07-04 | Microsoft 365. [§](ENGINEERING-MISSION.md#L184) | Required | NOT STARTED | — | — | — | — |
| MC-07-05 | Microsoft Exchange عبر الواجهات المدعومة. [§](ENGINEERING-MISSION.md#L185) | Required | NOT STARTED | — | — | — | — |
| MC-07-06 | Amazon SES. [§](ENGINEERING-MISSION.md#L186) | Required | NOT STARTED | — | — | — | — |
| MC-07-07 | Custom SMTP. [§](ENGINEERING-MISSION.md#L187) | Required | IN PROGRESS | [SMTP dispatcher](../../app/MailCenter/Delivery/ProviderSender.php), [TLS transport](../../app/MailCenter/Transport/SmtpSessionFactory.php) | [Account test](../../tests/Feature/MailCenterCustomAccountTest.php), [TLS fixture](../../tests/Fixtures/mail-transport-integration.php) | Owner DNS proof, SMTP TLS acceptance, Bcc privacy and MIME tested | External provider delivery remains pending. |
| MC-07-08 | IMAP. [§](ENGINEERING-MISSION.md#L188) | Required | IN PROGRESS | [Transport validation](../../app/MailCenter/Transport) | [Account test](../../tests/Feature/MailCenterCustomAccountTest.php), [resolver tests](../../tests/Unit/MailEndpointResolverTest.php) and [TLS fixture](../../tests/Fixtures/mail-transport-integration.php) | Encrypted storage, DNS address rejection and isolated TLS logins verified | Custom-account send and synchronization, and live external provider verification pending. |
| MC-07-09 | Zoho Mail. [§](ENGINEERING-MISSION.md#L189) | Required | NOT STARTED | — | — | — | — |
| MC-07-10 | Mailgun. [§](ENGINEERING-MISSION.md#L190) | Required | NOT STARTED | — | — | — | — |
| MC-07-11 | Brevo. [§](ENGINEERING-MISSION.md#L191) | Required | NOT STARTED | — | — | — | — |
| MC-07-12 | Postmark. [§](ENGINEERING-MISSION.md#L192) | Required | IN PROGRESS | [Postmark adapter](../../app/MailCenter/Providers/PostmarkServer.php), [Owner provisioning](../../app/Http/Controllers/MailCenter/PostmarkAccountController.php) | [Postmark feature tests](../../tests/Feature/MailCenterPostmarkTest.php), [Browser flow](../../tests/visual/mail-center-drafts.spec.ts) | Postmark Server and Email APIs support owner-confirmed transactional sending with verified domain ownership, encrypted credentials, attachments, disabled tracking and bounded backoff. | Authorized Postmark sandbox or live verification remains pending. The adapter is send-only. |
| MC-07-13 | Resend. [§](ENGINEERING-MISSION.md#L193) | Required | NOT STARTED | — | — | — | — |
| MC-07-14 | Gmail API. [§](ENGINEERING-MISSION.md#L197) | Required | IN PROGRESS | [OAuth adapters](../../app/MailCenter/Providers) and [account controller](../../app/Http/Controllers/MailCenter/AccountController.php) | [MailCenterOAuthTest](../../tests/Feature/MailCenterOAuthTest.php) | Google and Microsoft account-link tests passed with mocked HTTP | Live provider verification and mailbox operations pending |
| MC-07-15 | Microsoft Graph API. [§](ENGINEERING-MISSION.md#L198) | Required | IN PROGRESS | [OAuth adapters](../../app/MailCenter/Providers) and [account controller](../../app/Http/Controllers/MailCenter/AccountController.php) | [MailCenterOAuthTest](../../tests/Feature/MailCenterOAuthTest.php) | Google and Microsoft account-link tests passed with mocked HTTP | Live provider verification and mailbox operations pending |
| MC-07-16 | SMTP. [§](ENGINEERING-MISSION.md#L199) | Required | IN PROGRESS | [SMTP dispatcher](../../app/MailCenter/Delivery/ProviderSender.php), [TLS transport](../../app/MailCenter/Transport/SmtpSessionFactory.php) | [Account test](../../tests/Feature/MailCenterCustomAccountTest.php), [TLS fixture](../../tests/Fixtures/mail-transport-integration.php) | Owner DNS proof, SMTP TLS acceptance, Bcc privacy and MIME tested | External provider delivery remains pending. |
| MC-07-17 | IMAP. [§](ENGINEERING-MISSION.md#L200) | Required | IN PROGRESS | [Transport validation](../../app/MailCenter/Transport) | [Account test](../../tests/Feature/MailCenterCustomAccountTest.php), [resolver tests](../../tests/Unit/MailEndpointResolverTest.php) and [TLS fixture](../../tests/Fixtures/mail-transport-integration.php) | Encrypted storage, DNS address rejection and isolated TLS logins verified | Custom-account send and synchronization, and live external provider verification pending. |
| MC-07-18 | ثم استكمل بقية التكاملات وفق المعمارية الموحدة. [§](ENGINEERING-MISSION.md#L202) | Required | NOT STARTED | — | — | — | — |
| MC-07-19 | استخدم APIs الرسمية والمكتبات الموثوقة. [§](ENGINEERING-MISSION.md#L204) | Required | NOT STARTED | — | — | — | — |
| MC-07-20 | لا تستخدم طرقًا غير معتمدة للوصول إلى حسابات البريد. [§](ENGINEERING-MISSION.md#L206) | Required | NOT STARTED | — | — | — | — |
| MC-07-21 | يجب توضيح قدرات كل مزود داخل لوحة التحكم، وعدم إظهار وظائف غير مدعومة باعتبارها متاحة. [§](ENGINEERING-MISSION.md#L208) | Required | NOT STARTED | — | — | — | — |

## 08. إدارة حسابات البريد الإلكتروني

| Criterion ID | Requirement | Priority | Implementation Status | Source Code Reference | Test Reference | Verification Evidence | Known Limitations |
| --- | --- | --- | --- | --- | --- | --- | --- |
| MC-08-01 | إضافة حساب بريد إلكتروني. [§](ENGINEERING-MISSION.md#L216) | Required | IN PROGRESS | [OAuth adapters](../../app/MailCenter/Providers) and [account controller](../../app/Http/Controllers/MailCenter/AccountController.php) | [MailCenterOAuthTest](../../tests/Feature/MailCenterOAuthTest.php), [Owner workflow evidence](V1-ACCEPTANCE-MATRIX.md#owner-workflow-evidence) | Adds account-bound Google and Microsoft reconnect after current owner approval. Callback mismatches and provider failures preserve the existing mailbox and offline cache. | Live OAuth consent and provider receipt need staging. |
| MC-08-02 | ربط الحساب باستخدام OAuth 2.0 عند توفره. [§](ENGINEERING-MISSION.md#L217) | Required | IN PROGRESS | [OAuth adapters](../../app/MailCenter/Providers) and [account controller](../../app/Http/Controllers/MailCenter/AccountController.php) | [MailCenterOAuthTest](../../tests/Feature/MailCenterOAuthTest.php) | Google and Microsoft account-link tests passed with mocked HTTP | Live provider verification and mailbox operations pending |
| MC-08-03 | إضافة حسابات SMTP وIMAP. [§](ENGINEERING-MISSION.md#L218) | Required | IN PROGRESS | [Transport validation](../../app/MailCenter/Transport) | [Account test](../../tests/Feature/MailCenterCustomAccountTest.php), [resolver tests](../../tests/Unit/MailEndpointResolverTest.php) and [TLS fixture](../../tests/Fixtures/mail-transport-integration.php) | Encrypted storage, DNS address rejection and isolated TLS logins verified | Custom-account send and synchronization, and live external provider verification pending. |
| MC-08-04 | ربط أكثر من حساب. [§](ENGINEERING-MISSION.md#L219) | Required | IN PROGRESS | [OAuth adapters](../../app/MailCenter/Providers) and [account controller](../../app/Http/Controllers/MailCenter/AccountController.php) | [MailCenterOAuthTest](../../tests/Feature/MailCenterOAuthTest.php) | Google and Microsoft account-link tests passed with mocked HTTP | Live provider verification and mailbox operations pending |
| MC-08-05 | تحديد الحساب الافتراضي. [§](ENGINEERING-MISSION.md#L220) | Required | VERIFIED | [Account settings](../../app/Http/Controllers/MailCenter/AccountSettingsController.php) | [Settings test](../../tests/Feature/MailCenterAccountSettingsTest.php), [Owner workflow evidence](V1-ACCEPTANCE-MATRIX.md#owner-workflow-evidence) | Owner-scoped default selection and enabled state passed locally. Selected mailbox navigation, sync and sender id are verified independently. | Account revocation and provider-side removal remain distinct criteria. |
| MC-08-06 | اختبار الاتصال. [§](ENGINEERING-MISSION.md#L221) | Required | IN PROGRESS | [Transport validation](../../app/MailCenter/Transport) | [Account test](../../tests/Feature/MailCenterCustomAccountTest.php), [resolver tests](../../tests/Unit/MailEndpointResolverTest.php) and [TLS fixture](../../tests/Fixtures/mail-transport-integration.php) | Encrypted storage, DNS address rejection and isolated TLS logins verified | Custom-account send and synchronization, and live external provider verification pending. |
| MC-08-07 | اختبار إعدادات الإرسال والاستقبال. [§](ENGINEERING-MISSION.md#L222) | Required | IN PROGRESS | [Transport validation](../../app/MailCenter/Transport) | [Account test](../../tests/Feature/MailCenterCustomAccountTest.php), [resolver tests](../../tests/Unit/MailEndpointResolverTest.php) and [TLS fixture](../../tests/Fixtures/mail-transport-integration.php) | Encrypted storage, DNS address rejection and isolated TLS logins verified | Custom-account send and synchronization, and live external provider verification pending. |
| MC-08-08 | عرض حالة الحساب. [§](ENGINEERING-MISSION.md#L223) | Required | VERIFIED | [Accounts page](../../resources/js/pages/admin/mail-center/accounts.tsx) | [Account settings test](../../tests/Feature/MailCenterAccountSettingsTest.php) | Connected and disabled state is rendered and tested after updates. | — |
| MC-08-09 | عرض حالة المصادقة. [§](ENGINEERING-MISSION.md#L224) | Required | IN PROGRESS | [Accounts page](../../resources/js/pages/admin/mail-center/accounts.tsx) | [OAuth tests](../../tests/Feature/MailCenterOAuthTest.php) | Authentication expiration and initial connection state are implemented. | Live expired/revoked provider grant status remains pending. |
| MC-08-10 | إعادة المصادقة. [§](ENGINEERING-MISSION.md#L225) | Required | IN PROGRESS | [OAuth adapters](../../app/MailCenter/Providers) and [account controller](../../app/Http/Controllers/MailCenter/AccountController.php) | [MailCenterOAuthTest](../../tests/Feature/MailCenterOAuthTest.php) | Google and Microsoft account-link tests passed with mocked HTTP | Live provider verification and mailbox operations pending |
| MC-08-11 | تجديد رموز الوصول. [§](ENGINEERING-MISSION.md#L226) | Required | IN PROGRESS | [Inbox imports and account access](../../app/MailCenter/Mailbox) | [MailCenterInboxTest](../../tests/Feature/MailCenterInboxTest.php) | Mocked Gmail and Graph import, read state, deduplication and refresh passed | Recent summaries only. Full bodies, incremental sync, folders and live tests pending. |
| MC-08-12 | تفعيل الحساب. [§](ENGINEERING-MISSION.md#L227) | Required | VERIFIED | [Account settings](../../app/Http/Controllers/MailCenter/AccountSettingsController.php) | [Settings test](../../tests/Feature/MailCenterAccountSettingsTest.php), [Owner workflow evidence](V1-ACCEPTANCE-MATRIX.md#owner-workflow-evidence) | Enabled accounts link to their own Inbox. Local tests verify mailbox selection, credentials and cached data isolation. | Account revocation and provider-side removal remain distinct criteria. |
| MC-08-13 | تعطيل الحساب. [§](ENGINEERING-MISSION.md#L228) | Required | VERIFIED | [Account settings](../../app/Http/Controllers/MailCenter/AccountSettingsController.php) | [Settings test](../../tests/Feature/MailCenterAccountSettingsTest.php), [Owner workflow evidence](V1-ACCEPTANCE-MATRIX.md#owner-workflow-evidence) | Disabled accounts cannot sync or initiate a send. A disable during token refresh blocks the subsequent provider request. | Account revocation and provider-side removal remain distinct criteria. |
| MC-08-14 | حذف الحساب. [§](ENGINEERING-MISSION.md#L229) | Required | VERIFIED | [Disconnect controller](../../app/Http/Controllers/MailCenter/AccountSettingsController.php) | [Disconnect tests](../../tests/Feature/MailCenterDisconnectTest.php), [Browser test](../../tests/visual/mail-center-drafts.spec.ts) | An owner can delete a disabled linked account after password confirmation. | Provider grant revocation is tracked separately in MC-08-15. |
| MC-08-15 | إلغاء التفويض. [§](ENGINEERING-MISSION.md#L230) | Required | IN PROGRESS | [Disconnect](../../app/Http/Controllers/MailCenter/AccountSettingsController.php) and [Google revocation](../../app/MailCenter/Providers/AccountRevoker.php) | [Disconnect tests](../../tests/Feature/MailCenterDisconnectTest.php) | Ownership, confirmation, safe local removal and mocked Google revoke tested | Live Google revoke and provider-side Microsoft consent removal still need verification. |
| MC-08-16 | مراقبة حدود الإرسال. [§](ENGINEERING-MISSION.md#L231) | Required | NOT STARTED | — | — | — | — |
| MC-08-17 | مراقبة أخطاء المزامنة. [§](ENGINEERING-MISSION.md#L232) | Required | VERIFIED | [Sync handler](../../app/Http/Controllers/MailCenter/InboxController.php), [Accounts page](../../resources/js/pages/admin/mail-center/accounts.tsx) | [Inbox tests](../../tests/Feature/MailCenterInboxTest.php) | Accounts show the latest sync failure as a generic status and preserve the last successful sync time. | — |
| MC-08-18 | عرض آخر وقت للمزامنة. [§](ENGINEERING-MISSION.md#L233) | Required | VERIFIED | [Sync handler](../../app/Http/Controllers/MailCenter/InboxController.php), [Accounts page](../../resources/js/pages/admin/mail-center/accounts.tsx) | [Inbox tests](../../tests/Feature/MailCenterInboxTest.php) | Accounts show the latest sync failure as a generic status and preserve the last successful sync time. | — |
| MC-08-19 | يجب تشفير كلمات المرور وAccess Tokens وRefresh Tokens وأسرار الخدمات. [§](ENGINEERING-MISSION.md#L235) | Required | IN PROGRESS | [OAuth adapters](../../app/MailCenter/Providers) and [account controller](../../app/Http/Controllers/MailCenter/AccountController.php) | [MailCenterOAuthTest](../../tests/Feature/MailCenterOAuthTest.php), [Owner workflow evidence](V1-ACCEPTANCE-MATRIX.md#owner-workflow-evidence) | Mocks and the isolated SMTP/IMAP fixture verify credential storage and encrypted OAuth refresh fields. Reconnect and disable regressions protect the selected account. | Live credential renewal needs staging. |
| MC-08-20 | لا تعرض الأسرار داخل واجهة المستخدم أو سجلات النظام. [§](ENGINEERING-MISSION.md#L237) | Required | NOT STARTED | — | — | — | — |

## 09. إدارة هويات المرسلين المستقلة

| Criterion ID | Requirement | Priority | Implementation Status | Source Code Reference | Test Reference | Verification Evidence | Known Limitations |
| --- | --- | --- | --- | --- | --- | --- | --- |
| MC-09-01 | Display Name. [§](ENGINEERING-MISSION.md#L245) | Required | IN PROGRESS | [Identity and privacy controls](PRIVACY.md) | [MailCenterIdentityTest](../../tests/Feature/MailCenterIdentityTest.php) | Owner-linked address restrictions and privacy preview tested | Plain-text drafts and connected mailbox addresses only. Provider aliases, delivery and actual headers pending. |
| MC-09-02 | Verified From Address. [§](ENGINEERING-MISSION.md#L246) | Required | IN PROGRESS | [Identity and privacy controls](PRIVACY.md) | [MailCenterIdentityTest](../../tests/Feature/MailCenterIdentityTest.php) | Owner-linked address restrictions and privacy preview tested | Plain-text drafts and connected mailbox addresses only. Provider aliases, delivery and actual headers pending. |
| MC-09-03 | Reply-To Address. [§](ENGINEERING-MISSION.md#L247) | Required | IN PROGRESS | [Identity and privacy controls](PRIVACY.md) | [MailCenterIdentityTest](../../tests/Feature/MailCenterIdentityTest.php) | Owner-linked address restrictions and privacy preview tested | Plain-text drafts and connected mailbox addresses only. Provider aliases, delivery and actual headers pending. |
| MC-09-04 | Authorized Email Alias. [§](ENGINEERING-MISSION.md#L248) | Required | NOT STARTED | — | — | — | — |
| MC-09-05 | Independent Email Account. [§](ENGINEERING-MISSION.md#L249) | Required | IN PROGRESS | [Identity and privacy controls](PRIVACY.md) | [MailCenterIdentityTest](../../tests/Feature/MailCenterIdentityTest.php) | Owner-linked address restrictions and privacy preview tested | Plain-text drafts and connected mailbox addresses only. Provider aliases, delivery and actual headers pending. |
| MC-09-06 | Independent Domain. [§](ENGINEERING-MISSION.md#L250) | Required | NOT STARTED | — | — | — | — |
| MC-09-07 | Personal Signature. [§](ENGINEERING-MISSION.md#L251) | Required | IN PROGRESS | [Identity and privacy controls](PRIVACY.md) | [MailCenterIdentityTest](../../tests/Feature/MailCenterIdentityTest.php) | Owner-linked address restrictions and privacy preview tested | Plain-text drafts and connected mailbox addresses only. Provider aliases, delivery and actual headers pending. |
| MC-09-08 | Organization Signature. [§](ENGINEERING-MISSION.md#L252) | Required | IN PROGRESS | [Identity and privacy controls](PRIVACY.md) | [MailCenterIdentityTest](../../tests/Feature/MailCenterIdentityTest.php) | Owner-linked address restrictions and privacy preview tested | Plain-text drafts and connected mailbox addresses only. Provider aliases, delivery and actual headers pending. |
| MC-09-09 | Default Language. [§](ENGINEERING-MISSION.md#L253) | Required | IN PROGRESS | [Identity and privacy controls](PRIVACY.md) | [MailCenterIdentityTest](../../tests/Feature/MailCenterIdentityTest.php) | Owner-linked address restrictions and privacy preview tested | Plain-text drafts and connected mailbox addresses only. Provider aliases, delivery and actual headers pending. |
| MC-09-10 | Identity Status. [§](ENGINEERING-MISSION.md#L254) | Required | IN PROGRESS | [Identity and privacy controls](PRIVACY.md) | [MailCenterIdentityTest](../../tests/Feature/MailCenterIdentityTest.php) | Owner-linked address restrictions and privacy preview tested | Plain-text drafts and connected mailbox addresses only. Provider aliases, delivery and actual headers pending. |
| MC-09-11 | يجب أن يستطيع المالك إنشاء عدة هويات بريدية شرعية واختيار الهوية المناسبة لكل رسالة. [§](ENGINEERING-MISSION.md#L256) | Required | NOT STARTED | — | — | — | — |
| MC-09-12 | هوية شخصية. [§](ENGINEERING-MISSION.md#L260) | Required | NOT STARTED | — | — | — | — |
| MC-09-13 | هوية باحث مستقل. [§](ENGINEERING-MISSION.md#L261) | Required | NOT STARTED | — | — | — | — |
| MC-09-14 | هوية تجارية. [§](ENGINEERING-MISSION.md#L262) | Required | NOT STARTED | — | — | — | — |
| MC-09-15 | هوية دعم فني. [§](ENGINEERING-MISSION.md#L263) | Required | NOT STARTED | — | — | — | — |
| MC-09-16 | هوية علاقات عامة. [§](ENGINEERING-MISSION.md#L264) | Required | NOT STARTED | — | — | — | — |
| MC-09-17 | هوية مراسلات علمية. [§](ENGINEERING-MISSION.md#L265) | Required | NOT STARTED | — | — | — | — |
| MC-09-18 | هوية مؤسسية. [§](ENGINEERING-MISSION.md#L266) | Required | NOT STARTED | — | — | — | — |
| MC-09-19 | يجب التحقق من ملكية عنوان البريد أو صلاحية استخدامه لدى مزود الخدمة. [§](ENGINEERING-MISSION.md#L268) | Required | NOT STARTED | — | — | — | — |
| MC-09-20 | لا تسمح بانتحال الشخصيات أو تزوير عناوين البريد أو تجاوز المصادقة. [§](ENGINEERING-MISSION.md#L270) | Required | NOT STARTED | — | — | — | — |

## 10. استقلالية هوية المرسل عن NEXVARY

| Criterion ID | Requirement | Priority | Implementation Status | Source Code Reference | Test Reference | Verification Evidence | Known Limitations |
| --- | --- | --- | --- | --- | --- | --- | --- |
| MC-10-01 | هذا متطلب قبول أساسي وإلزامي. [§](ENGINEERING-MISSION.md#L276) | Required | NOT STARTED | — | — | — | — |
| MC-10-02 | عند إرسال رسالة باستخدام حساب بريد مستقل، يجب ألا يضيف التطبيق علامة NEXVARY التجارية أو نطاق Nexvary.com إلى الرسالة بصورة تلقائية. [§](ENGINEERING-MISSION.md#L278) | Required | NOT STARTED | — | — | — | — |
| MC-10-03 | عدم فرض Nexvary.com في From. [§](ENGINEERING-MISSION.md#L282) | Required | IN PROGRESS | [Delivery service](../../app/MailCenter/Delivery) and [outbox setup](DEPLOYMENT.md) | [MailCenterDeliveryTest](../../tests/Feature/MailCenterDeliveryTest.php) | Owner-confirmed schedule, cancel, independent MIME and retry verified with mock providers | Live delivery, provider quotas, inbound bounces and further providers pending. |
| MC-10-04 | عدم فرض Nexvary.com في Reply-To. [§](ENGINEERING-MISSION.md#L283) | Required | IN PROGRESS | [Delivery service](../../app/MailCenter/Delivery) and [outbox setup](DEPLOYMENT.md) | [MailCenterDeliveryTest](../../tests/Feature/MailCenterDeliveryTest.php) | Owner-confirmed schedule, cancel, independent MIME and retry verified with mock providers | Live delivery, provider quotas, inbound bounces and further providers pending. |
| MC-10-05 | عدم إضافة شعار NEXVARY. [§](ENGINEERING-MISSION.md#L284) | Required | IN PROGRESS | [Delivery service](../../app/MailCenter/Delivery) and [outbox setup](DEPLOYMENT.md) | [MailCenterDeliveryTest](../../tests/Feature/MailCenterDeliveryTest.php) | Owner-confirmed schedule, cancel, independent MIME and retry verified with mock providers | Live delivery, provider quotas, inbound bounces and further providers pending. |
| MC-10-06 | عدم إضافة توقيع NEXVARY. [§](ENGINEERING-MISSION.md#L285) | Required | IN PROGRESS | [Delivery service](../../app/MailCenter/Delivery) and [outbox setup](DEPLOYMENT.md) | [MailCenterDeliveryTest](../../tests/Feature/MailCenterDeliveryTest.php) | Owner-confirmed schedule, cancel, independent MIME and retry verified with mock providers | Live delivery, provider quotas, inbound bounces and further providers pending. |
| MC-10-07 | عدم إضافة عبارة Powered by NEXVARY. [§](ENGINEERING-MISSION.md#L286) | Required | NOT STARTED | — | — | — | — |
| MC-10-08 | عدم إضافة عبارة Sent via NEXVARY. [§](ENGINEERING-MISSION.md#L287) | Required | NOT STARTED | — | — | — | — |
| MC-10-09 | عدم إضافة روابط دعائية. [§](ENGINEERING-MISSION.md#L288) | Required | NOT STARTED | — | — | — | — |
| MC-10-10 | عدم إضافة روابط تتبع تابعة للموقع. [§](ENGINEERING-MISSION.md#L289) | Required | NOT STARTED | — | — | — | — |
| MC-10-11 | عدم إضافة صور مستضافة على Nexvary.com تلقائيًا. [§](ENGINEERING-MISSION.md#L290) | Required | NOT STARTED | — | — | — | — |
| MC-10-12 | عدم إضافة Custom Headers غير ضرورية تشير إلى المنصة. [§](ENGINEERING-MISSION.md#L291) | Required | NOT STARTED | — | — | — | — |
| MC-10-13 | استخدام Message-ID المتوافق مع آلية مزود البريد عندما يكون متاحًا. [§](ENGINEERING-MISSION.md#L292) | Required | NOT STARTED | — | — | — | — |
| MC-10-14 | المحافظة على ترويسات البريد الإلزامية وترويسات المصادقة والنقل. [§](ENGINEERING-MISSION.md#L293) | Required | NOT STARTED | — | — | — | — |
| MC-10-15 | الهدف هو فصل هوية منصة إدارة البريد عن هوية حساب البريد الخارجي، وليس التحايل على أنظمة التتبع أو المصادقة أو مكافحة إساءة الاستخدام. [§](ENGINEERING-MISSION.md#L295) | Required | NOT STARTED | — | — | — | — |
| MC-10-16 | لا تحذف ترويسات النقل الإلزامية ولا تدّعِ استحالة معرفة المصدر أو ضمان إخفاء الهوية بالكامل. [§](ENGINEERING-MISSION.md#L297) | Required | NOT STARTED | — | — | — | — |

## 11. مركز معاينة الخصوصية

| Criterion ID | Requirement | Priority | Implementation Status | Source Code Reference | Test Reference | Verification Evidence | Known Limitations |
| --- | --- | --- | --- | --- | --- | --- | --- |
| MC-11-01 | أنشئ Privacy Preview Center يسمح بفحص الرسالة قبل الإرسال. [§](ENGINEERING-MISSION.md#L303) | Required | VERIFIED | [Privacy preview](../../resources/js/pages/admin/mail-center/privacy.tsx), [Privacy inspection](../../app/MailCenter/Composition/DraftPrivacy.php) | [Identity tests](../../tests/Feature/MailCenterIdentityTest.php), [Delivery tests](../../tests/Feature/MailCenterDeliveryTest.php), [Chromium flows](../../tests/visual/mail-center-drafts.spec.ts) | The owner opens the preview for a saved draft and selects an authorized sender. Queueing requires explicit confirmation of that revision. | Provider-added transport and authentication headers are outside the draft preview. |
| MC-11-02 | عنوان المرسل. [§](ENGINEERING-MISSION.md#L307) | Required | VERIFIED | [Privacy preview](../../resources/js/pages/admin/mail-center/privacy.tsx), [Privacy inspection](../../app/MailCenter/Composition/DraftPrivacy.php) | [Identity tests](../../tests/Feature/MailCenterIdentityTest.php) | The preview shows the selected owner-linked From address and display name. The Standalone [per-mailbox default](PRIVACY-ACCEPTANCE.md#default-identity-per-mailbox) resolves only available identities and permits an explicit override. | Provider aliases are separately tracked. |
| MC-11-03 | عنوان استقبال الردود. [§](ENGINEERING-MISSION.md#L308) | Required | VERIFIED | [Privacy preview](../../resources/js/pages/admin/mail-center/privacy.tsx), [Privacy inspection](../../app/MailCenter/Composition/DraftPrivacy.php) | [Identity tests](../../tests/Feature/MailCenterIdentityTest.php) | The preview shows the authorized Reply-To when the selected identity has one. | Provider aliases are separately tracked. |
| MC-11-04 | التوقيع. [§](ENGINEERING-MISSION.md#L309) | Required | VERIFIED | [Privacy preview](../../resources/js/pages/admin/mail-center/privacy.tsx), [Privacy inspection](../../app/MailCenter/Composition/DraftPrivacy.php) | [Identity tests](../../tests/Feature/MailCenterIdentityTest.php), [Delivery tests](../../tests/Feature/MailCenterDeliveryTest.php) | The preview uses the selected identity signature. Tests verify the same signature on delivery. | The signature is plain text. |
| MC-11-05 | محتوى الرسالة. [§](ENGINEERING-MISSION.md#L310) | Required | VERIFIED | [Privacy preview](../../resources/js/pages/admin/mail-center/privacy.tsx), [Privacy inspection](../../app/MailCenter/Composition/DraftPrivacy.php) | [Identity tests](../../tests/Feature/MailCenterIdentityTest.php), [Delivery tests](../../tests/Feature/MailCenterDeliveryTest.php), [Chromium flows](../../tests/visual/mail-center-drafts.spec.ts) | The preview shows the saved message in plain text, Markdown or rich text. Redaction of recognized values is tested. | Sensitive-data detection is tracked separately. |
| MC-11-06 | روابط الرسالة. [§](ENGINEERING-MISSION.md#L311) | Required | VERIFIED | [Privacy preview](../../resources/js/pages/admin/mail-center/privacy.tsx), [Privacy inspection](../../app/MailCenter/Composition/DraftPrivacy.php) | [Identity tests](../../tests/Feature/MailCenterIdentityTest.php), [Delivery tests](../../tests/Feature/MailCenterDeliveryTest.php), [Chromium flows](../../tests/visual/mail-center-drafts.spec.ts) | Allowed link destinations are visible as text. Rich and Markdown links cannot be followed from the preview. | — |
| MC-11-07 | مصادر الصور. [§](ENGINEERING-MISSION.md#L312) | Required | IN PROGRESS | [Privacy inspection](../../app/MailCenter/Composition/DraftPrivacy.php) | [Identity tests](../../tests/Feature/MailCenterIdentityTest.php) | Body and recognized image URLs rendered as text, with detected labeled values redacted | Rich composition, expanded sensitive-data detection and live mailboxes pending. |
| MC-11-08 | ترويسات البريد التي يتحكم فيها التطبيق. [§](ENGINEERING-MISSION.md#L313) | Required | NOT STARTED | — | — | — | — |
| MC-11-09 | الإشارات غير المقصودة إلى العلامة التجارية NEXVARY. [§](ENGINEERING-MISSION.md#L314) | Required | VERIFIED | [Privacy preview](../../resources/js/pages/admin/mail-center/privacy.tsx), [Privacy inspection](../../app/MailCenter/Composition/DraftPrivacy.php) | [Identity tests](../../tests/Feature/MailCenterIdentityTest.php) | A visible warning uses literal case-insensitive detection in the draft or identity fields. | Provider transport headers are outside draft inspection. |
| MC-11-10 | البيانات الشخصية الحساسة. [§](ENGINEERING-MISSION.md#L315) | Required | IN PROGRESS | [Privacy inspection](../../app/MailCenter/Composition/DraftPrivacy.php) | [Identity tests](../../tests/Feature/MailCenterIdentityTest.php) | Body and recognized image URLs rendered as text, with detected labeled values redacted | Rich composition, expanded sensitive-data detection and live mailboxes pending. |
| MC-11-11 | المرفقات وبياناتها الوصفية عند الإمكان. [§](ENGINEERING-MISSION.md#L316) | Required | VERIFIED | [Metadata controller](../../app/Http/Controllers/MailCenter/PrivacyController.php), [Privacy preview](../../resources/js/pages/admin/mail-center/privacy.tsx), [Privacy inspection](../../app/MailCenter/Composition/DraftPrivacy.php) | [Delivery tests](../../tests/Feature/MailCenterDeliveryTest.php) | The preview shows attachment name, media type and size. Standalone recognizes PNG text, EXIF and timestamp blocks, with a separate clean copy on consent. [PNG evidence](PRIVACY-ACCEPTANCE.md#standalone-21-png-metadata) | Other file formats require separate metadata coverage. |
| MC-11-12 | اعرض تنبيهات واضحة قبل الإرسال. [§](ENGINEERING-MISSION.md#L318) | Required | VERIFIED | [Privacy preview](../../resources/js/pages/admin/mail-center/privacy.tsx), [Privacy inspection](../../app/MailCenter/Composition/DraftPrivacy.php) | [Identity tests](../../tests/Feature/MailCenterIdentityTest.php), [Chromium flows](../../tests/visual/mail-center-drafts.spec.ts) | Warnings appear before queueing for observed brand references and recognized sensitive values. Changing the approved draft requires confirmation again. | Detection is advisory and depends on recognizable values. |
| MC-11-13 | أنشئ Raw Email Header Viewer لعرض الترويسات الفعلية المتاحة للرسائل. [§](ENGINEERING-MISSION.md#L320) | Required | IN PROGRESS | [Message reader](../../app/MailCenter/Mailbox/MessageDetailReader.php) | [MailCenterMessageTest](../../tests/Feature/MailCenterMessageTest.php) and [browser test](../../tests/visual/mail-center-drafts.spec.ts) | Gmail and Graph available headers, fallback, and text rendering verified Standalone also summarizes provider-supplied routing and authentication header names. [Scope and evidence](PRIVACY-ACCEPTANCE.md#provider-header-summary). | Full original MIME and user-controlled HTML or remote image rendering pending. |
| MC-11-14 | نفذ اختبارات باستخدام صناديق بريد اختبار مصرح بها، ووضح الفرق بين البيانات التي يتحكم فيها التطبيق وتلك التي يتحكم فيها مزود البريد. [§](ENGINEERING-MISSION.md#L322) | Required | NOT STARTED | — | — | — | — |

## 12. محرر البريد الإلكتروني الاحترافي

| Criterion ID | Requirement | Priority | Implementation Status | Source Code Reference | Test Reference | Verification Evidence | Known Limitations |
| --- | --- | --- | --- | --- | --- | --- | --- |
| MC-12-01 | From. [§](ENGINEERING-MISSION.md#L330) | Required | IN PROGRESS | [Privacy preview](../../resources/js/pages/admin/mail-center/privacy.tsx), [Privacy inspection](../../app/MailCenter/Composition/DraftPrivacy.php) | [Identity tests](../../tests/Feature/MailCenterIdentityTest.php) | The owner chooses From in the privacy and approval step. | A From field inside the draft editor remains open. |
| MC-12-02 | To. [§](ENGINEERING-MISSION.md#L331) | Required | VERIFIED | [Draft editor](../../resources/js/pages/admin/mail-center/drafts.tsx) and [Draft routes](../../routes/mail-center.php) and [controller](../../app/Http/Controllers/MailCenter/DraftController.php) | [MailCenterDraftTest](../../tests/Feature/MailCenterDraftTest.php) | Laravel test on saved draft inputs | Draft editor scope |
| MC-12-03 | CC. [§](ENGINEERING-MISSION.md#L332) | Required | VERIFIED | [Draft editor](../../resources/js/pages/admin/mail-center/drafts.tsx) | [Draft tests](../../tests/Feature/MailCenterDraftTest.php), [Browser test](../../tests/visual/mail-center-drafts.spec.ts) | CC is entered, persisted and restored through the editor. | Delivery behavior is tracked separately in section 14. |
| MC-12-04 | BCC. [§](ENGINEERING-MISSION.md#L333) | Required | VERIFIED | [Draft editor](../../resources/js/pages/admin/mail-center/drafts.tsx) | [Draft tests](../../tests/Feature/MailCenterDraftTest.php), [Browser test](../../tests/visual/mail-center-drafts.spec.ts) | BCC is entered, persisted and restored separately from CC. | Provider envelope privacy is tracked separately. |
| MC-12-05 | Reply-To. [§](ENGINEERING-MISSION.md#L334) | Required | IN PROGRESS | [Privacy preview](../../resources/js/pages/admin/mail-center/privacy.tsx), [Privacy inspection](../../app/MailCenter/Composition/DraftPrivacy.php) | [Identity tests](../../tests/Feature/MailCenterIdentityTest.php) | The owner sets an authorized Reply-To on the identity and can inspect it before queueing. | The composer does not have a per-draft Reply-To selector. |
| MC-12-06 | Subject. [§](ENGINEERING-MISSION.md#L335) | Required | VERIFIED | [Draft editor](../../resources/js/pages/admin/mail-center/drafts.tsx) and [Draft routes](../../routes/mail-center.php) and [controller](../../app/Http/Controllers/MailCenter/DraftController.php) | [MailCenterDraftTest](../../tests/Feature/MailCenterDraftTest.php) | Laravel test on saved draft inputs | Draft editor scope |
| MC-12-07 | Rich Text Editor. [§](ENGINEERING-MISSION.md#L336) | Required | VERIFIED | [Rich editor](../../resources/js/components/admin/mail-center-rich-body.tsx), [HTML allowlist](../../app/MailCenter/Composition/FormattedBody.php) | [Chromium draft flow](../../tests/visual/mail-center-drafts.spec.ts), [Draft tests](../../tests/Feature/MailCenterDraftTest.php), [Delivery tests](../../tests/Feature/MailCenterDeliveryTest.php) | Arabic text can be formatted visually, saved and reopened. The owner reviews canonical markup before queueing. Existing text and Markdown modes are retained. | Inline images, fonts, sizes and colors are tracked separately. |
| MC-12-08 | Plain Text Mode. [§](ENGINEERING-MISSION.md#L337) | Required | VERIFIED | [Draft editor](../../resources/js/pages/admin/mail-center/drafts.tsx) and [Draft routes](../../routes/mail-center.php) and [controller](../../app/Http/Controllers/MailCenter/DraftController.php) | [MailCenterDraftTest](../../tests/Feature/MailCenterDraftTest.php) | Laravel test on saved draft inputs | Draft editor scope |
| MC-12-09 | HTML Email. [§](ENGINEERING-MISSION.md#L338) | Required | IN PROGRESS | [HTML renderer](../../app/MailCenter/Composition/FormattedBody.php), [Provider dispatch](../../app/MailCenter/Delivery/ProviderSender.php) | [Formatter tests](../../tests/Unit/FormattedMailBodyTest.php), [Draft tests](../../tests/Feature/MailCenterDraftTest.php), [Delivery tests](../../tests/Feature/MailCenterDeliveryTest.php), [TLS fixture](../../tests/Fixtures/mail-transport-integration.php) | Markdown and allowlisted rich HTML, including plain MIME alternatives for Gmail and SMTP, plus Graph HTML | Gmail and Graph are mocked. Staging delivery is pending. |
| MC-12-10 | الخطوط. [§](ENGINEERING-MISSION.md#L339) | Required | NOT STARTED | — | — | — | — |
| MC-12-11 | أحجام النصوص. [§](ENGINEERING-MISSION.md#L340) | Required | NOT STARTED | — | — | — | — |
| MC-12-12 | الألوان. [§](ENGINEERING-MISSION.md#L341) | Required | NOT STARTED | — | — | — | — |
| MC-12-13 | Bold / Italic / Underline. [§](ENGINEERING-MISSION.md#L342) | Required | VERIFIED | [Rich editor](../../resources/js/components/admin/mail-center-rich-body.tsx), [HTML allowlist](../../app/MailCenter/Composition/FormattedBody.php) | [Chromium draft flow](../../tests/visual/mail-center-drafts.spec.ts), [Draft tests](../../tests/Feature/MailCenterDraftTest.php), [Formatter tests](../../tests/Unit/FormattedMailBodyTest.php) | Bold, italic and underline controls apply formatting in the visual editor and allowed marks survive persistence and delivery. | — |
| MC-12-14 | القوائم. [§](ENGINEERING-MISSION.md#L343) | Required | VERIFIED | [Composer](../../resources/js/pages/admin/mail-center/drafts.tsx), [HTML renderer](../../app/MailCenter/Composition/FormattedBody.php) | [Formatter tests](../../tests/Unit/FormattedMailBodyTest.php) | Unordered list entries and ordered lists with non-default starts are supported. | — |
| MC-12-15 | الجداول. [§](ENGINEERING-MISSION.md#L344) | Required | VERIFIED | [HTML renderer](../../app/MailCenter/Composition/FormattedBody.php) | [Formatter tests](../../tests/Unit/FormattedMailBodyTest.php) | A Markdown table produces structured table headings and cells. Plain text separates cells. | — |
| MC-12-16 | المحاذاة. [§](ENGINEERING-MISSION.md#L345) | Required | VERIFIED | [Rich editor](../../resources/js/components/admin/mail-center-rich-body.tsx), [HTML allowlist](../../app/MailCenter/Composition/FormattedBody.php) | [Chromium draft flow](../../tests/visual/mail-center-drafts.spec.ts), [Draft tests](../../tests/Feature/MailCenterDraftTest.php), [Delivery tests](../../tests/Feature/MailCenterDeliveryTest.php) | Uses automatic direction by default and supports explicit left, right, center and justified alignment with allowlisted values. | Applies to paragraph and heading blocks. |
| MC-12-17 | الصور. [§](ENGINEERING-MISSION.md#L346) | Required | IN PROGRESS | [Attachment controller](../../app/Http/Controllers/MailCenter/AttachmentController.php) | [MailCenterAttachmentTest](../../tests/Feature/MailCenterAttachmentTest.php) and [MailCenterDeliveryTest](../../tests/Feature/MailCenterDeliveryTest.php) | Encryption, isolated download, blocked MIME and mocked outgoing attachments tested | Dedicated malware scanning, inbound and inline previews, general archive and large-file support pending. |
| MC-12-18 | الروابط. [§](ENGINEERING-MISSION.md#L347) | Required | VERIFIED | [HTML renderer](../../app/MailCenter/Composition/FormattedBody.php), [Composer](../../resources/js/pages/admin/mail-center/drafts.tsx) | [Formatter tests](../../tests/Unit/FormattedMailBodyTest.php), [Delivery tests](../../tests/Feature/MailCenterDeliveryTest.php) | Allowed HTTP(S) links survive delivery serialization. Unsafe targets and active preview links are excluded. | — |
| MC-12-19 | المرفقات. [§](ENGINEERING-MISSION.md#L348) | Required | IN PROGRESS | [Attachment controller](../../app/Http/Controllers/MailCenter/AttachmentController.php) | [MailCenterAttachmentTest](../../tests/Feature/MailCenterAttachmentTest.php) and [MailCenterDeliveryTest](../../tests/Feature/MailCenterDeliveryTest.php), [Daily browser flow](../../tests/visual/mail-center-drafts.spec.ts), [V1 milestone commands and outcomes](V1-ACCEPTANCE-MATRIX.md#daily-mailbox-evidence) | Supported files download and forward through the owner console. The simulated provider checks the forwarded bytes. Encryption, file limits and MIME rejection have Laravel coverage. | Inline previews, dedicated malware scanning, general archives, large files and live mailbox confirmation are pending. |
| MC-12-20 | السحب والإفلات. [§](ENGINEERING-MISSION.md#L349) | Required | IN PROGRESS | [Attachment controller](../../app/Http/Controllers/MailCenter/AttachmentController.php) | [MailCenterAttachmentTest](../../tests/Feature/MailCenterAttachmentTest.php) and [MailCenterDeliveryTest](../../tests/Feature/MailCenterDeliveryTest.php) | Encryption, isolated download, blocked MIME and mocked outgoing attachments tested | Dedicated malware scanning, inbound and inline previews, general archive and large-file support pending. |
| MC-12-21 | التوقيعات. [§](ENGINEERING-MISSION.md#L350) | Required | VERIFIED | [Sender identities](../../app/Models/MailIdentity.php), [HTML renderer](../../app/MailCenter/Composition/FormattedBody.php) | [Delivery tests](../../tests/Feature/MailCenterDeliveryTest.php) | An independent signature is added and tested in plain MIME and HTML. Authenticated sender approval controls delivery. | — |
| MC-12-22 | القوالب. [§](ENGINEERING-MISSION.md#L351) | Required | VERIFIED | [Template library](../../resources/js/pages/admin/mail-center/library.tsx), [Library controller](../../app/Http/Controllers/MailCenter/LibraryController.php), [Draft editor](../../resources/js/pages/admin/mail-center/drafts.tsx) | [Library tests](../../tests/Feature/MailCenterLibraryTest.php), [Chromium flow](../../tests/visual/mail-center-drafts.spec.ts) | Plain and formatted owner templates prefill an editable draft and preserve the template source. | — |
| MC-12-23 | المعاينة. [§](ENGINEERING-MISSION.md#L352) | Required | VERIFIED | [Preview page](../../resources/js/pages/admin/mail-center/privacy.tsx) | [Preview tests](../../tests/Feature/MailCenterIdentityTest.php), [Browser test](../../tests/visual/mail-center-drafts.spec.ts), [Owner workflow evidence](V1-ACCEPTANCE-MATRIX.md#owner-workflow-evidence) | Owner reviews the saved draft, authorized identity and file snapshot. The confirmation token also binds the revision of a failed or canceled delivery under review. | Rich composition is tracked in separate rows. |
| MC-12-24 | الحفظ التلقائي. [§](ENGINEERING-MISSION.md#L353) | Required | NOT STARTED | — | — | — | — |
| MC-12-25 | استعادة المسودات. [§](ENGINEERING-MISSION.md#L354) | Required | VERIFIED | [Draft editor](../../resources/js/pages/admin/mail-center/drafts.tsx) and [Draft routes](../../routes/mail-center.php) and [controller](../../app/Http/Controllers/MailCenter/DraftController.php) | [MailCenterDraftTest](../../tests/Feature/MailCenterDraftTest.php) | Laravel test on saved draft inputs | Draft editor scope |
| MC-12-26 | جدولة الإرسال. [§](ENGINEERING-MISSION.md#L355) | Required | IN PROGRESS | [Delivery service](../../app/MailCenter/Delivery) and [outbox setup](DEPLOYMENT.md) | [MailCenterDeliveryTest](../../tests/Feature/MailCenterDeliveryTest.php) | Owner-confirmed schedule, cancel, independent MIME and retry verified with mock providers | Live delivery, provider quotas, inbound bounces and further providers pending. |
| MC-12-27 | Reply. [§](ENGINEERING-MISSION.md#L356) | Required | VERIFIED | [Draft composition](../../app/MailCenter/Composition/CorrespondenceDraft.php), [Message actions](../../app/Http/Controllers/MailCenter/MessageController.php), [Provider delivery](../../app/MailCenter/Delivery/ProviderSender.php) | [Correspondence tests](../../tests/Feature/MailCenterMessageTest.php), [Browser flow](../../tests/visual/mail-center-drafts.spec.ts), [SMTP fixture](../../tests/Fixtures/mail-transport-integration.php), [V1 milestone commands and outcomes](V1-ACCEPTANCE-MATRIX.md#daily-mailbox-evidence) | Opens an editable draft addressed to Reply-To or From. Owner approval precedes delivery. Tests verify references in Graph, Gmail and SMTP wire formats. | OAuth wire behavior uses mocks. The isolated TLS fixture verifies SMTP reply headers. Live mailbox threading remains pending. |
| MC-12-28 | Reply All. [§](ENGINEERING-MISSION.md#L357) | Required | VERIFIED | [Draft composition](../../app/MailCenter/Composition/CorrespondenceDraft.php), [Message actions](../../app/Http/Controllers/MailCenter/MessageController.php), [Provider delivery](../../app/MailCenter/Delivery/ProviderSender.php) | [Correspondence tests](../../tests/Feature/MailCenterMessageTest.php), [Browser flow](../../tests/visual/mail-center-drafts.spec.ts), [SMTP fixture](../../tests/Fixtures/mail-transport-integration.php), [V1 milestone commands and outcomes](V1-ACCEPTANCE-MATRIX.md#daily-mailbox-evidence) | Uses source To and CC, deduplicates addresses, and excludes linked owner addresses and Bcc. Chromium verifies the editable recipient fields from a synchronized Gmail fixture. | Live mailbox threading remains pending. |
| MC-12-29 | Forward. [§](ENGINEERING-MISSION.md#L358) | Required | VERIFIED | [Draft composition](../../app/MailCenter/Composition/CorrespondenceDraft.php), [Message actions](../../app/Http/Controllers/MailCenter/MessageController.php), [Provider delivery](../../app/MailCenter/Delivery/ProviderSender.php), [Attachment checks](../../app/MailCenter/Mailbox/InboundAttachments.php) | [Correspondence tests](../../tests/Feature/MailCenterMessageTest.php), [Browser flow](../../tests/visual/mail-center-drafts.spec.ts), [SMTP fixture](../../tests/Fixtures/mail-transport-integration.php), [V1 milestone commands and outcomes](V1-ACCEPTANCE-MATRIX.md#daily-mailbox-evidence) | Opens an editable draft with no recipients and the readable original. Chromium verifies approval, dispatch and forwarded attachment bytes under a Gmail simulation. Missing or changed opted-in files prevent draft creation. | Inline content, files omitted by the provider, and live delivery need separate verification. |
| MC-12-30 | دعم العربية RTL. [§](ENGINEERING-MISSION.md#L359) | Required | IN PROGRESS | [Draft editor](../../resources/js/pages/admin/mail-center/drafts.tsx) | [Browser draft test](../../tests/visual/mail-center-drafts.spec.ts) | Desktop and Android Chromium draft scenarios passed | Mail Center-wide browser coverage pending |
| MC-12-31 | دعم الإنجليزية LTR. [§](ENGINEERING-MISSION.md#L360) | Required | IN PROGRESS | [Draft editor](../../resources/js/pages/admin/mail-center/drafts.tsx) | [Browser draft test](../../tests/visual/mail-center-drafts.spec.ts) | Desktop and Android Chromium draft scenarios passed | Mail Center-wide browser coverage pending |
| MC-12-32 | يجب أن يكون المحرر سريعًا وآمنًا ومتوافقًا مع الهواتف والأجهزة اللوحية وأجهزة الكمبيوتر. [§](ENGINEERING-MISSION.md#L362) | Required | NOT STARTED | — | — | — | — |

## 13. إدارة صناديق البريد

| Criterion ID | Requirement | Priority | Implementation Status | Source Code Reference | Test Reference | Verification Evidence | Known Limitations |
| --- | --- | --- | --- | --- | --- | --- | --- |
| MC-13-01 | All Accounts. [§](ENGINEERING-MISSION.md#L370) | Required | IN PROGRESS | [Inbox imports and account access](../../app/MailCenter/Mailbox) | [MailCenterInboxTest](../../tests/Feature/MailCenterInboxTest.php) | Mocked Gmail and Graph import, read state, deduplication and refresh passed | Recent summaries only. Full bodies, incremental sync, folders and live tests pending. |
| MC-13-02 | Unified Inbox. [§](ENGINEERING-MISSION.md#L371) | Required | VERIFIED | [Unified inbox](../../resources/js/pages/admin/mail-center/inbox.tsx), [Inbox controller](../../app/Http/Controllers/MailCenter/InboxController.php) | [Inbox tests](../../tests/Feature/MailCenterInboxTest.php), [Browser tests](../../tests/visual/mail-center-drafts.spec.ts), [V1 milestone commands and outcomes](V1-ACCEPTANCE-MATRIX.md#daily-mailbox-evidence) | The owner can filter and sort cached messages across linked mailboxes. Desktop and mobile Chromium synchronize and open a message from the selected mailbox in the ordinary Inbox. | Advanced search and full remote mailbox management have separate rows. |
| MC-13-03 | Inbox. [§](ENGINEERING-MISSION.md#L372) | Required | IN PROGRESS | [Inbox imports and account access](../../app/MailCenter/Mailbox) | [MailCenterInboxTest](../../tests/Feature/MailCenterInboxTest.php), [Daily browser flow](../../tests/visual/mail-center-drafts.spec.ts), [V1 milestone commands and outcomes](V1-ACCEPTANCE-MATRIX.md#daily-mailbox-evidence) | Laravel verifies Gmail History and Graph Delta resume and deduplication. Chromium reads the message body from a synchronized Gmail fixture. The isolated IMAP TLS fixture verifies bounded UID sync. | The cache covers the Inbox with provider-specific batch and retention limits. Live mailbox tests are pending. |
| MC-13-04 | Sent. [§](ENGINEERING-MISSION.md#L373) | Required | IN PROGRESS | [Delivery views](../../resources/js/pages/admin/mail-center/outbox.tsx) | [MailCenterDeliveryTest](../../tests/Feature/MailCenterDeliveryTest.php), [Daily browser flow](../../tests/visual/mail-center-drafts.spec.ts), [V1 milestone commands and outcomes](V1-ACCEPTANCE-MATRIX.md#daily-mailbox-evidence) | The Sent view lists provider-accepted deliveries from the local outbox. Chromium sees simulated Gmail acceptance after the owner confirms the saved forward. Available provider Sent folders can be browsed separately. | Background import of provider Sent folders and live delivery are pending. |
| MC-13-05 | Drafts. [§](ENGINEERING-MISSION.md#L374) | Required | VERIFIED | [Draft routes](../../routes/mail-center.php) and [controller](../../app/Http/Controllers/MailCenter/DraftController.php) | [MailCenterDraftTest](../../tests/Feature/MailCenterDraftTest.php) | Create, list, edit, delete, and enforce owner scope | Local plain-text drafts |
| MC-13-06 | Outbox. [§](ENGINEERING-MISSION.md#L375) | Required | IN PROGRESS | [Delivery service](../../app/MailCenter/Delivery) and [outbox setup](DEPLOYMENT.md) | [MailCenterDeliveryTest](../../tests/Feature/MailCenterDeliveryTest.php) | Owner-confirmed schedule, cancel, independent MIME and retry verified with mock providers | Live delivery, provider quotas, inbound bounces and further providers pending. |
| MC-13-07 | Scheduled. [§](ENGINEERING-MISSION.md#L376) | Required | IN PROGRESS | [Delivery views](../../resources/js/pages/admin/mail-center/outbox.tsx) | [MailCenterDeliveryTest](../../tests/Feature/MailCenterDeliveryTest.php) | Provider-accepted and owner-scheduled messages separated with local scope | Provider folder synchronization and external validation pending. |
| MC-13-08 | Starred. [§](ENGINEERING-MISSION.md#L377) | Required | IN PROGRESS | [Provider actions](../../app/MailCenter/Mailbox/InboxActions.php), [Message controls](../../resources/js/pages/admin/mail-center/message.tsx), [Inbox filter](../../resources/js/pages/admin/mail-center/inbox.tsx) | [Mailbox state tests](../../tests/Feature/MailCenterStateTest.php), [IMAP TLS fixture](../../tests/Fixtures/mail-transport-integration.php), [Browser flow](../../tests/visual/mail-center-drafts.spec.ts) | Star and remove star on supported inbox messages. Filter synchronized inbox messages across accounts. | Other folders and live Google and Microsoft mailboxes are pending. |
| MC-13-09 | Important. [§](ENGINEERING-MISSION.md#L378) | Required | NOT STARTED | — | — | — | — |
| MC-13-10 | Archive. [§](ENGINEERING-MISSION.md#L379) | Required | IN PROGRESS | [Folder directory](../../app/MailCenter/Mailbox/FolderDirectory.php), [Folder controls](../../resources/js/pages/admin/mail-center/folders.tsx), [Inbox actions](../../app/MailCenter/Mailbox/InboxActions.php) | [Folder feature tests](../../tests/Feature/MailCenterFoldersTest.php), [IMAP TLS fixture](../../tests/Fixtures/mail-transport-integration.php), [Mailbox action tests](../../tests/Feature/MailCenterStateTest.php), [Daily browser flow](../../tests/visual/mail-center-drafts.spec.ts), [V1 milestone commands and outcomes](V1-ACCEPTANCE-MATRIX.md#daily-mailbox-evidence) | The owner can browse paged Gmail and Graph results and use the provider Archive action. Chromium verifies a Gmail message disappears from Inbox and appears in Archive following confirmation. | Named IMAP folders are read-only and bounded. Live staging is pending. |
| MC-13-11 | Spam. [§](ENGINEERING-MISSION.md#L380) | Required | IN PROGRESS | [Folder directory](../../app/MailCenter/Mailbox/FolderDirectory.php), [Folder controls](../../resources/js/pages/admin/mail-center/folders.tsx), [Inbox actions](../../app/MailCenter/Mailbox/InboxActions.php) | [Folder feature tests](../../tests/Feature/MailCenterFoldersTest.php), [IMAP TLS fixture](../../tests/Fixtures/mail-transport-integration.php), [Mailbox action tests](../../tests/Feature/MailCenterStateTest.php), [V1 milestone commands and outcomes](V1-ACCEPTANCE-MATRIX.md#daily-mailbox-evidence) | Gmail and Graph use provider spam operations. Provider pages can be traversed when a continuation is available. Named IMAP folders can be opened read-only. | IMAP moves and live staging are pending. |
| MC-13-12 | Trash. [§](ENGINEERING-MISSION.md#L381) | Required | IN PROGRESS | [Folder directory](../../app/MailCenter/Mailbox/FolderDirectory.php), [Folder controls](../../resources/js/pages/admin/mail-center/folders.tsx), [Inbox actions](../../app/MailCenter/Mailbox/InboxActions.php) | [Folder feature tests](../../tests/Feature/MailCenterFoldersTest.php), [IMAP TLS fixture](../../tests/Fixtures/mail-transport-integration.php), [Mailbox action tests](../../tests/Feature/MailCenterStateTest.php), [V1 milestone commands and outcomes](V1-ACCEPTANCE-MATRIX.md#daily-mailbox-evidence) | Gmail and Graph use provider trash operations and expose the destination where supported. The Graph simulation verifies removal from the source and the read state in Deleted Items. | IMAP moves and live staging are pending. |
| MC-13-13 | Failed Messages. [§](ENGINEERING-MISSION.md#L382) | Required | IN PROGRESS | [Outbox states](../../app/MailCenter/Delivery/DeliveryState.php), [Outbox view](../../resources/js/pages/admin/mail-center/outbox.tsx) | [Delivery tests](../../tests/Feature/MailCenterDeliveryTest.php) | Definitive failures are persisted and displayed in the Outbox. | A dedicated failed-messages view remains open. |
| MC-13-14 | Contacts. [§](ENGINEERING-MISSION.md#L383) | Required | VERIFIED | [Library view](../../resources/js/pages/admin/mail-center/library.tsx), [Library controller](../../app/Http/Controllers/MailCenter/LibraryController.php) | [Library tests](../../tests/Feature/MailCenterLibraryTest.php), [Chromium flows](../../tests/visual/mail-center-drafts.spec.ts) | Contacts are available from the workspace and scoped to the owner. Tests cover persistence, CSV and suppression. | — |
| MC-13-15 | Templates. [§](ENGINEERING-MISSION.md#L384) | Required | VERIFIED | [Library view](../../resources/js/pages/admin/mail-center/library.tsx), [Library controller](../../app/Http/Controllers/MailCenter/LibraryController.php) | [Library tests](../../tests/Feature/MailCenterLibraryTest.php), [Chromium flows](../../tests/visual/mail-center-drafts.spec.ts) | The owner opens a template from the workspace and can use it to begin a separately editable draft. | — |
| MC-13-16 | Sender Identities. [§](ENGINEERING-MISSION.md#L385) | Required | VERIFIED | [Identity screen](../../resources/js/pages/admin/mail-center/identities.tsx), [Identity controller](../../app/Http/Controllers/MailCenter/IdentityController.php) | [Identity tests](../../tests/Feature/MailCenterIdentityTest.php), [Chromium flows](../../tests/visual/mail-center-drafts.spec.ts) | The workspace exposes sender identities backed by authorized, owner-linked addresses. | Provider aliases and advanced signatures remain separate. |
| MC-13-17 | Settings. [§](ENGINEERING-MISSION.md#L386) | Required | NOT STARTED | — | — | — | — |
| MC-13-18 | البحث المتقدم. [§](ENGINEERING-MISSION.md#L390) | Required | IN PROGRESS | [Owner-scoped search](../../app/MailCenter/Mailbox/InboxSearch.php), [Inbox filters](../../resources/js/pages/admin/mail-center/inbox.tsx) | [Search feature tests](../../tests/Feature/MailCenterSearchTest.php), [Chromium flow](../../tests/visual/mail-center-drafts.spec.ts) | Query the owner’s synchronized sender, subject and preview, with dates, mailbox and read-state filters. | Full remote bodies and provider-side search are outside the current implementation. |
| MC-13-19 | التصفية. [§](ENGINEERING-MISSION.md#L391) | Required | VERIFIED | [Unified inbox](../../resources/js/pages/admin/mail-center/inbox.tsx), [Inbox controller](../../app/Http/Controllers/MailCenter/InboxController.php) | [Inbox tests](../../tests/Feature/MailCenterInboxTest.php), [Browser tests](../../tests/visual/mail-center-drafts.spec.ts), [Chromium inbox flow](../../tests/visual/mail-center-drafts.spec.ts) | The owner sees cached messages across linked mailboxes and can filter by read state and mailbox, and sort by date. Applying successive filters retains the open advanced-search panel and its unsent query. | Advanced search and full remote mailbox management have separate rows. |
| MC-13-20 | ترتيب الرسائل. [§](ENGINEERING-MISSION.md#L392) | Required | VERIFIED | [Unified inbox](../../resources/js/pages/admin/mail-center/inbox.tsx), [Inbox controller](../../app/Http/Controllers/MailCenter/InboxController.php) | [Inbox tests](../../tests/Feature/MailCenterInboxTest.php), [Browser tests](../../tests/visual/mail-center-drafts.spec.ts) | The owner sees cached messages across linked mailboxes and can filter by read state and mailbox, and sort by date. | Advanced search and full remote mailbox management have separate rows. |
| MC-13-21 | المحادثات المترابطة. [§](ENGINEERING-MISSION.md#L393) | Required | IN PROGRESS | [Thread lookup](../../app/MailCenter/Mailbox/InboxConversation.php), [IMAP thread reference](../../app/MailCenter/Mailbox/ImapThreadReference.php) | [Conversation scopes](../../tests/Feature/MailCenterMessageTest.php), [IMAP parser](../../tests/Unit/ImapThreadReferenceTest.php), [TLS fixture](../../tests/Fixtures/mail-transport-integration.php) | Gmail and Graph group locally by provider thread. IMAP groups new imports by References or reply/referenced Message-ID in the same mailbox. | Only synchronized messages are listed. Existing IMAP summaries do not backfill their headers, and incomplete reference chains may produce separate groups. |
| MC-13-22 | التحديد المتعدد. [§](ENGINEERING-MISSION.md#L394) | Required | NOT STARTED | — | — | — | — |
| MC-13-23 | إدارة التصنيفات. [§](ENGINEERING-MISSION.md#L395) | Required | IN PROGRESS | [Folder directory](../../app/MailCenter/Mailbox/FolderDirectory.php), [Folder controls](../../resources/js/pages/admin/mail-center/folders.tsx) | [Folder feature tests](../../tests/Feature/MailCenterFoldersTest.php), [IMAP TLS fixture](../../tests/Fixtures/mail-transport-integration.php), [V1 milestone commands and outcomes](V1-ACCEPTANCE-MATRIX.md#daily-mailbox-evidence) | Open Gmail labels and Graph and IMAP folders. Gmail and Graph message pages can be traversed. The Graph directory supports continuations at root and child levels. Create Gmail labels, root folders and nested Graph folders. | Rename and delete remain open. The Gmail label directory and IMAP browsing are bounded. |
| MC-13-24 | نقل الرسائل. [§](ENGINEERING-MISSION.md#L396) | Required | IN PROGRESS | [Provider actions](../../app/MailCenter/Mailbox/InboxActions.php), [Message controls](../../resources/js/pages/admin/mail-center/message.tsx) | [Mailbox state tests](../../tests/Feature/MailCenterStateTest.php), [IMAP TLS fixture](../../tests/Fixtures/mail-transport-integration.php), [Folder feature tests](../../tests/Feature/MailCenterFoldersTest.php) and [Daily browser flow](../../tests/visual/mail-center-drafts.spec.ts), [V1 milestone commands and outcomes](V1-ACCEPTANCE-MATRIX.md#daily-mailbox-evidence) | Gmail and Graph route supported moves through provider operations and update any matching cached Inbox entry after confirmation. Tests verify source and destination listings on refresh. | Arbitrary folder moves, IMAP moves and live provider verification are pending. |
| MC-13-25 | الأرشفة. [§](ENGINEERING-MISSION.md#L397) | Required | IN PROGRESS | [Provider actions](../../app/MailCenter/Mailbox/InboxActions.php), [Message controls](../../resources/js/pages/admin/mail-center/message.tsx) | [Mailbox state tests](../../tests/Feature/MailCenterStateTest.php), [IMAP TLS fixture](../../tests/Fixtures/mail-transport-integration.php), [Folder feature tests](../../tests/Feature/MailCenterFoldersTest.php) and [Daily browser flow](../../tests/visual/mail-center-drafts.spec.ts), [V1 milestone commands and outcomes](V1-ACCEPTANCE-MATRIX.md#daily-mailbox-evidence) | The provider Archive action clears the cached Inbox entry after confirmation. Chromium traverses a later Gmail page and verifies the moved message in Archive after refresh. | IMAP moves and live staging are pending. |
| MC-13-26 | وضع علامة مقروء وغير مقروء. [§](ENGINEERING-MISSION.md#L398) | Required | VERIFIED | [Provider actions](../../app/MailCenter/Mailbox/InboxActions.php), [Message controls](../../resources/js/pages/admin/mail-center/message.tsx), [IMAP flag operations](../../app/MailCenter/Mailbox/ImapMailboxReader.php) | [Mailbox state tests](../../tests/Feature/MailCenterStateTest.php), [IMAP TLS fixture](../../tests/Fixtures/mail-transport-integration.php), [Folder feature tests](../../tests/Feature/MailCenterFoldersTest.php) and [Daily browser flow](../../tests/visual/mail-center-drafts.spec.ts), [V1 milestone commands and outcomes](V1-ACCEPTANCE-MATRIX.md#daily-mailbox-evidence) | The owner can mark a synchronized message or a Gmail or Graph folder message read or unread. Provider confirmations update the Inbox cache. Tests verify folder state on refresh and reject stale sync writes. | Google and Microsoft use mocks. IMAP synchronized Inbox flags use isolated verified TLS. Named IMAP folder messages are read-only. |
| MC-13-27 | اختصارات لوحة المفاتيح. [§](ENGINEERING-MISSION.md#L399) | Required | NOT STARTED | — | — | — | — |
| MC-13-28 | تحديث الرسائل. [§](ENGINEERING-MISSION.md#L400) | Required | VERIFIED | [Inbox controls](../../resources/js/pages/admin/mail-center/inbox.tsx), [Synchronization](../../app/MailCenter/Mailbox/InboxSynchronization.php) | [Inbox feature tests](../../tests/Feature/MailCenterInboxTest.php), [Browser flow](../../tests/visual/mail-center-drafts.spec.ts) | The Inbox can request a refresh for the selected enabled mailbox and shows success, another page or failure. | Live provider coverage is tracked separately. |
| MC-13-29 | عرض المرفقات. [§](ENGINEERING-MISSION.md#L401) | Required | VERIFIED | [Message reader](../../app/Http/Controllers/MailCenter/MessageController.php), [Folder attachment controls](../../app/Http/Controllers/MailCenter/FoldersController.php) | [Folder feature tests](../../tests/Feature/MailCenterFoldersTest.php), [IMAP TLS fixture](../../tests/Fixtures/mail-transport-integration.php), [Message feature tests](../../tests/Feature/MailCenterMessageTest.php), [Daily browser flow](../../tests/visual/mail-center-drafts.spec.ts), [V1 milestone commands and outcomes](V1-ACCEPTANCE-MATRIX.md#daily-mailbox-evidence) | Displays eligible attachment names and sizes, explains supported download limits and permits owner-scoped downloads with MIME verification. Chromium verifies file bytes and omission of a file over the limit. | Inline presentation and unsupported media types remain open. |
| MC-13-30 | راعِ الاختلاف بين إمكانيات مزودي البريد. [§](ENGINEERING-MISSION.md#L403) | Required | IN PROGRESS | [Provider model](../../app/MailCenter/Providers/Provider.php), [Inbox actions](../../app/MailCenter/Mailbox/InboxActions.php), [Setup guide](PROVIDER-SETUP.md) | [Postmark tests](../../tests/Feature/MailCenterPostmarkTest.php), [Inbox action tests](../../tests/Feature/MailCenterStateTest.php) | Postmark is send-only. Gmail, Graph and IMAP expose the message operations supported by their adapters. | Additional providers and unsupported capabilities remain open. |

## 14. محرك إرسال البريد

| Criterion ID | Requirement | Priority | Implementation Status | Source Code Reference | Test Reference | Verification Evidence | Known Limitations |
| --- | --- | --- | --- | --- | --- | --- | --- |
| MC-14-01 | Background Job Queue. [§](ENGINEERING-MISSION.md#L411) | Required | IN PROGRESS | [Delivery service](../../app/MailCenter/Delivery) and [outbox setup](DEPLOYMENT.md) | [MailCenterDeliveryTest](../../tests/Feature/MailCenterDeliveryTest.php) | Owner-confirmed schedule, cancel, independent MIME and retry verified with mock providers | Live delivery, provider quotas, inbound bounces and further providers pending. |
| MC-14-02 | Scheduled Sending. [§](ENGINEERING-MISSION.md#L412) | Required | IN PROGRESS | [Delivery service](../../app/MailCenter/Delivery) and [outbox setup](DEPLOYMENT.md) | [MailCenterDeliveryTest](../../tests/Feature/MailCenterDeliveryTest.php) | Owner-confirmed schedule, cancel, independent MIME and retry verified with mock providers | Live delivery, provider quotas, inbound bounces and further providers pending. |
| MC-14-03 | Controlled Retry. [§](ENGINEERING-MISSION.md#L413) | Required | IN PROGRESS | [Delivery service](../../app/MailCenter/Delivery) and [outbox setup](DEPLOYMENT.md) | [MailCenterDeliveryTest](../../tests/Feature/MailCenterDeliveryTest.php), [Owner workflow evidence](V1-ACCEPTANCE-MATRIX.md#owner-workflow-evidence) | HTTP 429 uses bounded backoff. Definitive rejections allow a fresh owner review. Timeouts, uncertain responses and previous failures without a definitive rejection marker remain ineligible for retry. | Staging provider responses and delivery remain unverified. |
| MC-14-04 | Exponential Backoff. [§](ENGINEERING-MISSION.md#L414) | Required | IN PROGRESS | [Delivery service](../../app/MailCenter/Delivery) and [outbox setup](DEPLOYMENT.md) | [MailCenterDeliveryTest](../../tests/Feature/MailCenterDeliveryTest.php) | Owner-confirmed schedule, cancel, independent MIME and retry verified with mock providers | Live delivery, provider quotas, inbound bounces and further providers pending. |
| MC-14-05 | Rate Limiting. [§](ENGINEERING-MISSION.md#L415) | Required | NOT STARTED | — | — | — | — |
| MC-14-06 | Provider Quotas. [§](ENGINEERING-MISSION.md#L416) | Required | NOT STARTED | — | — | — | — |
| MC-14-07 | Idempotency. [§](ENGINEERING-MISSION.md#L417) | Required | IN PROGRESS | [Delivery service](../../app/MailCenter/Delivery) and [outbox setup](DEPLOYMENT.md) | [MailCenterDeliveryTest](../../tests/Feature/MailCenterDeliveryTest.php), [Owner workflow evidence](V1-ACCEPTANCE-MATRIX.md#owner-workflow-evidence) | A transaction verifies the reviewed snapshot and serializes queueing by draft. The worker atomically claims a queued row. An interleaved worker and a repeated confirmation cannot duplicate the attempt. | Live delivery needs staging. |
| MC-14-08 | Duplicate Prevention. [§](ENGINEERING-MISSION.md#L418) | Required | IN PROGRESS | [Outbox worker](../../app/MailCenter/Delivery/DispatchOutbox.php), [Outbox operations](DEPLOYMENT.md) | [Delivery tests](../../tests/Feature/MailCenterDeliveryTest.php), [Owner workflow evidence](V1-ACCEPTANCE-MATRIX.md#owner-workflow-evidence) | Atomic claim before sending. Interrupted claims move to Deferred and late results cannot reopen them. A canceled or definitively rejected delivery requires a fresh owner approval. | Live provider validation is pending. |
| MC-14-09 | Error Handling. [§](ENGINEERING-MISSION.md#L419) | Required | IN PROGRESS | [Outbox worker](../../app/MailCenter/Delivery/DispatchOutbox.php), [Outbox operations](DEPLOYMENT.md) | [Delivery tests](../../tests/Feature/MailCenterDeliveryTest.php) | Atomic claim before sending. Interrupted claims are deferred after 30 minutes and a late response cannot reopen them. | A separate owner recovery workflow and external provider validation are pending. |
| MC-14-10 | Bounce Management. [§](ENGINEERING-MISSION.md#L420) | Required | NOT STARTED | — | — | — | — |
| MC-14-11 | Delivery Notifications. [§](ENGINEERING-MISSION.md#L421) | Required | NOT STARTED | — | — | — | — |
| MC-14-12 | Dead Letter Queue. [§](ENGINEERING-MISSION.md#L422) | Required | IN PROGRESS | [Outbox worker](../../app/MailCenter/Delivery/DispatchOutbox.php), [Outbox operations](DEPLOYMENT.md) | [Delivery tests](../../tests/Feature/MailCenterDeliveryTest.php) | Atomic claim before sending. Interrupted claims are deferred after 30 minutes and a late response cannot reopen them. | A separate owner recovery workflow and external provider validation are pending. |
| MC-14-13 | Cancel Scheduled Messages. [§](ENGINEERING-MISSION.md#L423) | Required | VERIFIED | [Delivery controller](../../app/Http/Controllers/MailCenter/DeliveryController.php), [Outbox states](../../app/MailCenter/Delivery/DeliveryState.php), [Outbox view](../../resources/js/pages/admin/mail-center/outbox.tsx) | [Delivery tests](../../tests/Feature/MailCenterDeliveryTest.php) | The owner can cancel a scheduled delivery before dispatch. Tests verify cancellation and rescheduling without an early send. | — |
| MC-14-14 | Draft. [§](ENGINEERING-MISSION.md#L427) | Required | VERIFIED | [Draft storage](../../app/Models/MailDraft.php), [Delivery controller](../../app/Http/Controllers/MailCenter/DeliveryController.php) | [Draft tests](../../tests/Feature/MailCenterDraftTest.php), [Delivery tests](../../tests/Feature/MailCenterDeliveryTest.php) | The pre-queue draft is stored encrypted. Dispatch requires explicit owner approval for that saved revision. | The draft precedes creation of an outbox record. |
| MC-14-15 | Scheduled. [§](ENGINEERING-MISSION.md#L428) | Required | IN PROGRESS | [Delivery service](../../app/MailCenter/Delivery) and [outbox setup](DEPLOYMENT.md) | [MailCenterDeliveryTest](../../tests/Feature/MailCenterDeliveryTest.php) | Owner-confirmed schedule, cancel, independent MIME and retry verified with mock providers | Live delivery, provider quotas, inbound bounces and further providers pending. |
| MC-14-16 | Queued. [§](ENGINEERING-MISSION.md#L429) | Required | VERIFIED | [Outbox worker](../../app/MailCenter/Delivery/DispatchOutbox.php), [Outbox operations](DEPLOYMENT.md) | [Delivery tests](../../tests/Feature/MailCenterDeliveryTest.php) | Atomic claim before sending. Interrupted claims are deferred after 30 minutes and a late response cannot reopen them. | — |
| MC-14-17 | Sending. [§](ENGINEERING-MISSION.md#L430) | Required | VERIFIED | [Outbox worker](../../app/MailCenter/Delivery/DispatchOutbox.php), [Outbox operations](DEPLOYMENT.md) | [Delivery tests](../../tests/Feature/MailCenterDeliveryTest.php) | Atomic claim before sending. Interrupted claims are deferred after 30 minutes and a late response cannot reopen them. | — |
| MC-14-18 | Provider Accepted. [§](ENGINEERING-MISSION.md#L431) | Required | IN PROGRESS | [Delivery service](../../app/MailCenter/Delivery) and [outbox setup](DEPLOYMENT.md) | [MailCenterDeliveryTest](../../tests/Feature/MailCenterDeliveryTest.php) | Owner-confirmed schedule, cancel, independent MIME and retry verified with mock providers | Live delivery, provider quotas, inbound bounces and further providers pending. |
| MC-14-19 | Delivered. [§](ENGINEERING-MISSION.md#L432) | Required | NOT STARTED | — | — | — | — |
| MC-14-20 | Deferred. [§](ENGINEERING-MISSION.md#L433) | Required | VERIFIED | [Outbox worker](../../app/MailCenter/Delivery/DispatchOutbox.php), [Outbox states](../../app/MailCenter/Delivery/DeliveryState.php), [Outbox view](../../resources/js/pages/admin/mail-center/outbox.tsx) | [Delivery tests](../../tests/Feature/MailCenterDeliveryTest.php) | Unconfirmed or interrupted delivery remains deferred and is never automatically resent. A late result cannot overwrite the recovered state. | Resolution of uncertain provider outcomes requires owner review. |
| MC-14-21 | Bounced. [§](ENGINEERING-MISSION.md#L434) | Required | NOT STARTED | — | — | — | — |
| MC-14-22 | Failed. [§](ENGINEERING-MISSION.md#L435) | Required | VERIFIED | [Outbox states](../../app/MailCenter/Delivery/DeliveryState.php), [Outbox view](../../resources/js/pages/admin/mail-center/outbox.tsx) | [Delivery tests](../../tests/Feature/MailCenterDeliveryTest.php), [Postmark tests](../../tests/Feature/MailCenterPostmarkTest.php) | The engine persists failed results when a delivery is rejected or a recipient is suppressed before dispatch. | Provider bounce processing is separate. |
| MC-14-23 | Cancelled. [§](ENGINEERING-MISSION.md#L436) | Required | VERIFIED | [Outbox states](../../app/MailCenter/Delivery/DeliveryState.php), [Outbox view](../../resources/js/pages/admin/mail-center/outbox.tsx) | [Delivery tests](../../tests/Feature/MailCenterDeliveryTest.php) | Owner cancellation persists the Cancelled status and stops the queued message before a provider request. | — |
| MC-14-24 | لا تعتبر قبول مزود البريد للرسالة إثباتًا لوصولها إلى المستلم. [§](ENGINEERING-MISSION.md#L438) | Required | NOT STARTED | — | — | — | — |
| MC-14-25 | لا تتجاوز حدود مزودي البريد أو سياسات مكافحة الرسائل المزعجة. [§](ENGINEERING-MISSION.md#L440) | Required | NOT STARTED | — | — | — | — |
| MC-14-26 | عالج حالات انقطاع الاتصال وإعادة التشغيل دون إرسال الرسائل مرتين. [§](ENGINEERING-MISSION.md#L442) | Required | NOT STARTED | — | — | — | — |

## 15. استقبال ومزامنة البريد

| Criterion ID | Requirement | Priority | Implementation Status | Source Code Reference | Test Reference | Verification Evidence | Known Limitations |
| --- | --- | --- | --- | --- | --- | --- | --- |
| MC-15-01 | Gmail API Synchronization. [§](ENGINEERING-MISSION.md#L450) | Required | IN PROGRESS | [Gmail History](../../app/MailCenter/Mailbox/GmailInboxSync.php), [Graph Delta](../../app/MailCenter/Mailbox/GraphInboxSync.php), [Sync service](../../app/MailCenter/Mailbox/InboxSynchronization.php) | [Inbox tests](../../tests/Feature/MailCenterInboxTest.php), [IMAP TLS fixture](../../tests/Fixtures/mail-transport-integration.php) | Encrypted Inbox cursors support progress across bounded batches. Gmail and Graph handle provider removals and read-state changes. | Live OAuth provider verification, provider folders, IMAP read-state reconciliation and background sync remain open. |
| MC-15-02 | Microsoft Graph Synchronization. [§](ENGINEERING-MISSION.md#L451) | Required | IN PROGRESS | [Graph delta](../../app/MailCenter/Mailbox/GraphInboxSync.php), [IMAP reader](../../app/MailCenter/Mailbox/ImapMailboxReader.php) | [Inbox tests](../../tests/Feature/MailCenterInboxTest.php), [IMAP TLS fixture](../../tests/Fixtures/mail-transport-integration.php) | Graph resumes encrypted delta links, handles removals and read changes, and restarts after expiry. IMAP supports bounded incrementality. | Gmail history, all-folder synchronization and live provider verification remain open. |
| MC-15-03 | IMAP Synchronization. [§](ENGINEERING-MISSION.md#L452) | Required | IN PROGRESS | [IMAP reader](../../app/MailCenter/Mailbox/ImapMailboxReader.php) | [TLS fixture](../../tests/Fixtures/mail-transport-integration.php) | Native TLS EXAMINE, durable incremental UID batches and bounded single-part and multipart body parsing tested | External IMAP mailbox, other folders, existing-message read-state reconciliation, large IMAP attachments and multipart subtype coverage beyond mixed, alternative and related remain pending. |
| MC-15-04 | Webhooks عند توفرها. [§](ENGINEERING-MISSION.md#L453) | Required | NOT STARTED | — | — | — | — |
| MC-15-05 | Incremental Synchronization. [§](ENGINEERING-MISSION.md#L454) | Required | IN PROGRESS | [Gmail History](../../app/MailCenter/Mailbox/GmailInboxSync.php), [Graph Delta](../../app/MailCenter/Mailbox/GraphInboxSync.php), [Sync service](../../app/MailCenter/Mailbox/InboxSynchronization.php) | [Inbox tests](../../tests/Feature/MailCenterInboxTest.php), [IMAP TLS fixture](../../tests/Fixtures/mail-transport-integration.php), [Daily browser flow](../../tests/visual/mail-center-drafts.spec.ts), [V1 milestone commands and outcomes](V1-ACCEPTANCE-MATRIX.md#daily-mailbox-evidence) | Encrypted Gmail History, Graph Delta and IMAP UID cursors resume bounded Inbox batches. Feature tests and Chromium verify deduplication and status. The isolated TLS fixture exercises IMAP cursor persistence. | Live provider verification and background sync remain open. |
| MC-15-06 | Message Threading. [§](ENGINEERING-MISSION.md#L455) | Required | IN PROGRESS | [Conversation query](../../app/MailCenter/Mailbox/InboxConversation.php), [Message page](../../resources/js/pages/admin/mail-center/message.tsx) | [Message tests](../../tests/Feature/MailCenterMessageTest.php), [Inbox tests](../../tests/Feature/MailCenterInboxTest.php) | Gmail and Graph group cached Inbox messages by provider identifiers within one mailbox. | Full remote conversation history, IMAP threading, and provider mailbox verification remain open. |
| MC-15-07 | Attachment Retrieval. [§](ENGINEERING-MISSION.md#L456) | Required | IN PROGRESS | [Inbound attachment reader](../../app/MailCenter/Mailbox/InboundAttachments.php) | [Correspondence tests](../../tests/Feature/MailCenterMessageTest.php), [Browser flow](../../tests/visual/mail-center-drafts.spec.ts), [SMTP fixture](../../tests/Fixtures/mail-transport-integration.php) | Owner-scoped reads retrieve on-demand files with detected MIME validation on all implemented mailbox providers. | Supported files only, with bounded fetch size. OAuth tests use mocks. |
| MC-15-08 | Read/Unread Synchronization. [§](ENGINEERING-MISSION.md#L457) | Required | IN PROGRESS | [Provider actions](../../app/MailCenter/Mailbox/InboxActions.php), [Inbox synchronization](../../app/MailCenter/Mailbox/InboxSynchronization.php), [IMAP flags](../../app/MailCenter/Mailbox/ImapMailboxReader.php) | [Mailbox state tests](../../tests/Feature/MailCenterStateTest.php), [IMAP TLS fixture](../../tests/Fixtures/mail-transport-integration.php) | Read and star state is read and written through implemented providers. IMAP refreshes the most recent 20 previously imported UIDs even when no new message is received. | Older IMAP flags and live OAuth mailboxes remain pending. |
| MC-15-09 | Folder Synchronization. [§](ENGINEERING-MISSION.md#L458) | Required | IN PROGRESS | [Folder directory](../../app/MailCenter/Mailbox/FolderDirectory.php), [Folder controls](../../resources/js/pages/admin/mail-center/folders.tsx) | [Folder feature tests](../../tests/Feature/MailCenterFoldersTest.php), [IMAP TLS fixture](../../tests/Fixtures/mail-transport-integration.php), [Daily browser flow](../../tests/visual/mail-center-drafts.spec.ts), [V1 milestone commands and outcomes](V1-ACCEPTANCE-MATRIX.md#daily-mailbox-evidence) | Gmail and Graph messages can be read page by page on demand. Graph also pages root and child folder lists. Nested IMAP folders support bounded read-only listing over TLS. | Durable synchronization is scoped to Inbox. Live provider folder verification is pending. |
| MC-15-10 | Duplicate Detection. [§](ENGINEERING-MISSION.md#L459) | Required | IN PROGRESS | [Inbox imports and account access](../../app/MailCenter/Mailbox) | [MailCenterInboxTest](../../tests/Feature/MailCenterInboxTest.php), [Daily browser flow](../../tests/visual/mail-center-drafts.spec.ts), [V1 milestone commands and outcomes](V1-ACCEPTANCE-MATRIX.md#daily-mailbox-evidence) | Laravel verifies owner-scoped deduplication, cursor resume and provider removals. Desktop and mobile Chromium sync a disposable Gmail mailbox twice and find exactly one copy. | Live providers remain unverified. |
| MC-15-11 | New Message Notifications. [§](ENGINEERING-MISSION.md#L460) | Required | NOT STARTED | — | — | — | — |
| MC-15-12 | يجب التعامل مع انقطاع الاتصال وفشل المزامنة دون فقدان البيانات. [§](ENGINEERING-MISSION.md#L462) | Required | IN PROGRESS | [Atomic sync state](../../app/MailCenter/Mailbox/InboxSynchronization.php) | [Inbox tests](../../tests/Feature/MailCenterInboxTest.php) | A failed remote batch leaves local rows and cursors intact. Successful pages commit together with their cursors. | Live staging and background recovery are pending. |
| MC-15-13 | اعرض حالة المزامنة بصورة حقيقية داخل لوحة التحكم. [§](ENGINEERING-MISSION.md#L464) | Required | IN PROGRESS | [Account settings](../../app/Http/Controllers/MailCenter/AccountController.php), [Sync status](../../app/MailCenter/Mailbox/InboxSynchronization.php) | [Inbox tests](../../tests/Feature/MailCenterInboxTest.php), [Browser flow](../../tests/visual/mail-center-drafts.spec.ts), [V1 milestone commands and outcomes](V1-ACCEPTANCE-MATRIX.md#daily-mailbox-evidence) | Account and Inbox pages report provider-backed success, bounded continuation, retry and failure. Chromium checks the success status after a repeated Inbox sync. | Live monitoring and notification integration are pending. |

## 16. إدارة المرفقات

| Criterion ID | Requirement | Priority | Implementation Status | Source Code Reference | Test Reference | Verification Evidence | Known Limitations |
| --- | --- | --- | --- | --- | --- | --- | --- |
| MC-16-01 | PDF. [§](ENGINEERING-MISSION.md#L472) | Required | IN PROGRESS | [Attachment controller](../../app/Http/Controllers/MailCenter/AttachmentController.php) | [MailCenterAttachmentTest](../../tests/Feature/MailCenterAttachmentTest.php) and [MailCenterDeliveryTest](../../tests/Feature/MailCenterDeliveryTest.php) | Encryption, isolated download, blocked MIME and mocked outgoing attachments tested | Dedicated malware scanning, inbound and inline previews, general archive and large-file support pending. |
| MC-16-02 | Word. [§](ENGINEERING-MISSION.md#L473) | Required | IN PROGRESS | [Attachment controller](../../app/Http/Controllers/MailCenter/AttachmentController.php) | [MailCenterAttachmentTest](../../tests/Feature/MailCenterAttachmentTest.php) and [MailCenterDeliveryTest](../../tests/Feature/MailCenterDeliveryTest.php) | Encryption, isolated download, blocked MIME and mocked outgoing attachments tested | Dedicated malware scanning, inbound and inline previews, general archive and large-file support pending. |
| MC-16-03 | Excel. [§](ENGINEERING-MISSION.md#L474) | Required | IN PROGRESS | [Attachment controller](../../app/Http/Controllers/MailCenter/AttachmentController.php) | [MailCenterAttachmentTest](../../tests/Feature/MailCenterAttachmentTest.php) and [MailCenterDeliveryTest](../../tests/Feature/MailCenterDeliveryTest.php) | Encryption, isolated download, blocked MIME and mocked outgoing attachments tested | Dedicated malware scanning, inbound and inline previews, general archive and large-file support pending. |
| MC-16-04 | PowerPoint. [§](ENGINEERING-MISSION.md#L475) | Required | IN PROGRESS | [Attachment controller](../../app/Http/Controllers/MailCenter/AttachmentController.php) | [MailCenterAttachmentTest](../../tests/Feature/MailCenterAttachmentTest.php) and [MailCenterDeliveryTest](../../tests/Feature/MailCenterDeliveryTest.php) | Encryption, isolated download, blocked MIME and mocked outgoing attachments tested | Dedicated malware scanning, inbound and inline previews, general archive and large-file support pending. |
| MC-16-05 | الصور. [§](ENGINEERING-MISSION.md#L476) | Required | IN PROGRESS | [Attachment controller](../../app/Http/Controllers/MailCenter/AttachmentController.php) | [MailCenterAttachmentTest](../../tests/Feature/MailCenterAttachmentTest.php) and [MailCenterDeliveryTest](../../tests/Feature/MailCenterDeliveryTest.php) | Encryption, isolated download, blocked MIME and mocked outgoing attachments tested | Dedicated malware scanning, inbound and inline previews, general archive and large-file support pending. |
| MC-16-06 | الملفات النصية. [§](ENGINEERING-MISSION.md#L477) | Required | IN PROGRESS | [Attachment controller](../../app/Http/Controllers/MailCenter/AttachmentController.php) | [MailCenterAttachmentTest](../../tests/Feature/MailCenterAttachmentTest.php) and [MailCenterDeliveryTest](../../tests/Feature/MailCenterDeliveryTest.php) | Encryption, isolated download, blocked MIME and mocked outgoing attachments tested | Dedicated malware scanning, inbound and inline previews, general archive and large-file support pending. |
| MC-16-07 | الملفات المضغوطة المسموح بها. [§](ENGINEERING-MISSION.md#L478) | Required | NOT STARTED | — | — | — | — |
| MC-16-08 | المرفقات العلمية. [§](ENGINEERING-MISSION.md#L479) | Required | NOT STARTED | — | — | — | — |
| MC-16-09 | المعاينة الآمنة. [§](ENGINEERING-MISSION.md#L480) | Required | NOT STARTED | — | — | — | — |
| MC-16-10 | التنزيل. [§](ENGINEERING-MISSION.md#L481) | Required | IN PROGRESS | [Inbound attachment service](../../app/MailCenter/Mailbox/InboundAttachments.php), [draft attachment controller](../../app/Http/Controllers/MailCenter/AttachmentController.php) | [Inbox message tests](../../tests/Feature/MailCenterMessageTest.php), [attachment tests](../../tests/Feature/MailCenterAttachmentTest.php), [Daily browser flow](../../tests/visual/mail-center-drafts.spec.ts), [V1 milestone commands and outcomes](V1-ACCEPTANCE-MATRIX.md#daily-mailbox-evidence) | Chromium downloads a supported file through the owner console and compares the exact bytes. Laravel covers owner-scoped access and the isolated TLS fixture covers IMAP attachment download. | IMAP messages outside the fetch limit and live provider validation remain pending. |
| MC-16-11 | التحقق من حجم الملف. [§](ENGINEERING-MISSION.md#L482) | Required | IN PROGRESS | [Inbound attachment service](../../app/MailCenter/Mailbox/InboundAttachments.php), [draft attachment controller](../../app/Http/Controllers/MailCenter/AttachmentController.php) | [Inbox message tests](../../tests/Feature/MailCenterMessageTest.php), [attachment tests](../../tests/Feature/MailCenterAttachmentTest.php), [Daily browser flow](../../tests/visual/mail-center-drafts.spec.ts), [V1 milestone commands and outcomes](V1-ACCEPTANCE-MATRIX.md#daily-mailbox-evidence) | Laravel exercises attachment count and size limits. Chromium checks that an oversized file is omitted and that the message explains the download limits. | Live provider validation and support beyond the configured limits remain pending. |
| MC-16-12 | التحقق من نوع الملف الحقيقي. [§](ENGINEERING-MISSION.md#L483) | Required | IN PROGRESS | [Inbound attachment service](../../app/MailCenter/Mailbox/InboundAttachments.php), [draft attachment controller](../../app/Http/Controllers/MailCenter/AttachmentController.php) | [Inbox message tests](../../tests/Feature/MailCenterMessageTest.php), [attachment tests](../../tests/Feature/MailCenterAttachmentTest.php), [V1 milestone commands and outcomes](V1-ACCEPTANCE-MATRIX.md#daily-mailbox-evidence) | Laravel verifies attachment types by detected MIME at download or forwarding and rejects disallowed content. The Gmail browser fixture verifies the supported text file path. | Live provider validation remains pending. |
| MC-16-13 | فحص البرمجيات الضارة عند توفر خدمة مناسبة. [§](ENGINEERING-MISSION.md#L484) | Required | NOT STARTED | — | — | — | — |
| MC-16-14 | عرض حجم المرفقات. [§](ENGINEERING-MISSION.md#L485) | Required | IN PROGRESS | [Inbound attachment service](../../app/MailCenter/Mailbox/InboundAttachments.php), [draft attachment controller](../../app/Http/Controllers/MailCenter/AttachmentController.php) | [Inbox message tests](../../tests/Feature/MailCenterMessageTest.php), [attachment tests](../../tests/Feature/MailCenterAttachmentTest.php) | Owner-only OAuth and bounded IMAP attachment downloads verify actual type and size. Native TLS fixture verifies IMAP download. | IMAP messages outside the wire-size limit and live provider validation remain pending. |
| MC-16-15 | حذف الملفات غير المستخدمة. [§](ENGINEERING-MISSION.md#L486) | Required | IN PROGRESS | [Attachment controller](../../app/Http/Controllers/MailCenter/AttachmentController.php) | [MailCenterAttachmentTest](../../tests/Feature/MailCenterAttachmentTest.php) and [MailCenterDeliveryTest](../../tests/Feature/MailCenterDeliveryTest.php) | Encryption, isolated download, blocked MIME and mocked outgoing attachments tested | Dedicated malware scanning, inbound and inline previews, general archive and large-file support pending. |
| MC-16-16 | امنع تنفيذ الملفات المرفقة على الخادم. [§](ENGINEERING-MISSION.md#L488) | Required | NOT STARTED | — | — | — | — |
| MC-16-17 | احمِ روابط تنزيل المرفقات باستخدام صلاحيات الوصول المناسبة. [§](ENGINEERING-MISSION.md#L490) | Required | VERIFIED | [Inbound attachment reader](../../app/MailCenter/Mailbox/InboundAttachments.php) and [draft attachment controls](../../app/Http/Controllers/MailCenter/AttachmentController.php) | [Message tests](../../tests/Feature/MailCenterMessageTest.php), [Folder tests](../../tests/Feature/MailCenterFoldersTest.php) and [Attachment tests](../../tests/Feature/MailCenterAttachmentTest.php), [Owner workflow evidence](V1-ACCEPTANCE-MATRIX.md#owner-workflow-evidence) | Owner-scoped draft, Inbox and folder attachment routes reject other users or mismatched links. Browser download verifies exact bytes and the TLS fixture verifies IMAP retrieval. | Live provider attachment delivery is tracked separately. |

## 17. إدارة جهات الاتصال

| Criterion ID | Requirement | Priority | Implementation Status | Source Code Reference | Test Reference | Verification Evidence | Known Limitations |
| --- | --- | --- | --- | --- | --- | --- | --- |
| MC-17-01 | إضافة جهات الاتصال. [§](ENGINEERING-MISSION.md#L498) | Required | IN PROGRESS | [Library controller](../../app/Http/Controllers/MailCenter/LibraryController.php) and [CSV](../../app/Http/Controllers/MailCenter/ContactCsvController.php) | [MailCenterLibraryTest](../../tests/Feature/MailCenterLibraryTest.php) and [delivery tests](../../tests/Feature/MailCenterDeliveryTest.php) | Encrypted entries, duplicate checks, consent, and CSV verified | Account-wide contact search and correspondence history pending. |
| MC-17-02 | تعديل جهات الاتصال. [§](ENGINEERING-MISSION.md#L499) | Required | IN PROGRESS | [Library controller](../../app/Http/Controllers/MailCenter/LibraryController.php) and [CSV](../../app/Http/Controllers/MailCenter/ContactCsvController.php) | [MailCenterLibraryTest](../../tests/Feature/MailCenterLibraryTest.php) and [delivery tests](../../tests/Feature/MailCenterDeliveryTest.php) | Encrypted entries, duplicate checks, consent, and CSV verified | Account-wide contact search and correspondence history pending. |
| MC-17-03 | حذف جهات الاتصال. [§](ENGINEERING-MISSION.md#L500) | Required | IN PROGRESS | [Library controller](../../app/Http/Controllers/MailCenter/LibraryController.php) and [CSV](../../app/Http/Controllers/MailCenter/ContactCsvController.php) | [MailCenterLibraryTest](../../tests/Feature/MailCenterLibraryTest.php) and [delivery tests](../../tests/Feature/MailCenterDeliveryTest.php) | Encrypted entries, duplicate checks, consent, and CSV verified | Account-wide contact search and correspondence history pending. |
| MC-17-04 | المجموعات. [§](ENGINEERING-MISSION.md#L501) | Required | IN PROGRESS | [Library controller](../../app/Http/Controllers/MailCenter/LibraryController.php) and [CSV](../../app/Http/Controllers/MailCenter/ContactCsvController.php) | [MailCenterLibraryTest](../../tests/Feature/MailCenterLibraryTest.php) and [delivery tests](../../tests/Feature/MailCenterDeliveryTest.php) | Encrypted entries, duplicate checks, consent, and CSV verified | Account-wide contact search and correspondence history pending. |
| MC-17-05 | التصنيفات. [§](ENGINEERING-MISSION.md#L502) | Required | IN PROGRESS | [Library controller](../../app/Http/Controllers/MailCenter/LibraryController.php) and [CSV](../../app/Http/Controllers/MailCenter/ContactCsvController.php) | [MailCenterLibraryTest](../../tests/Feature/MailCenterLibraryTest.php) and [delivery tests](../../tests/Feature/MailCenterDeliveryTest.php) | Encrypted entries, duplicate checks, consent, and CSV verified | Account-wide contact search and correspondence history pending. |
| MC-17-06 | الملاحظات. [§](ENGINEERING-MISSION.md#L503) | Required | IN PROGRESS | [Library controller](../../app/Http/Controllers/MailCenter/LibraryController.php) and [CSV](../../app/Http/Controllers/MailCenter/ContactCsvController.php) | [MailCenterLibraryTest](../../tests/Feature/MailCenterLibraryTest.php) and [delivery tests](../../tests/Feature/MailCenterDeliveryTest.php) | Encrypted entries, duplicate checks, consent, and CSV verified | Account-wide contact search and correspondence history pending. |
| MC-17-07 | سجل المراسلات. [§](ENGINEERING-MISSION.md#L504) | Required | NOT STARTED | — | — | — | — |
| MC-17-08 | البحث المتقدم. [§](ENGINEERING-MISSION.md#L505) | Required | IN PROGRESS | [Library controller](../../app/Http/Controllers/MailCenter/LibraryController.php) and [CSV](../../app/Http/Controllers/MailCenter/ContactCsvController.php) | [MailCenterLibraryTest](../../tests/Feature/MailCenterLibraryTest.php) and [delivery tests](../../tests/Feature/MailCenterDeliveryTest.php) | Encrypted entries, duplicate checks, consent, and CSV verified | Account-wide contact search and correspondence history pending. |
| MC-17-09 | استيراد CSV. [§](ENGINEERING-MISSION.md#L506) | Required | IN PROGRESS | [Library controller](../../app/Http/Controllers/MailCenter/LibraryController.php) and [CSV](../../app/Http/Controllers/MailCenter/ContactCsvController.php) | [MailCenterLibraryTest](../../tests/Feature/MailCenterLibraryTest.php) and [delivery tests](../../tests/Feature/MailCenterDeliveryTest.php) | Encrypted entries, duplicate checks, consent, and CSV verified | Account-wide contact search and correspondence history pending. |
| MC-17-10 | تصدير CSV. [§](ENGINEERING-MISSION.md#L507) | Required | IN PROGRESS | [Library controller](../../app/Http/Controllers/MailCenter/LibraryController.php) and [CSV](../../app/Http/Controllers/MailCenter/ContactCsvController.php) | [MailCenterLibraryTest](../../tests/Feature/MailCenterLibraryTest.php) and [delivery tests](../../tests/Feature/MailCenterDeliveryTest.php) | Encrypted entries, duplicate checks, consent, and CSV verified | Account-wide contact search and correspondence history pending. |
| MC-17-11 | اكتشاف التكرار. [§](ENGINEERING-MISSION.md#L508) | Required | IN PROGRESS | [Library controller](../../app/Http/Controllers/MailCenter/LibraryController.php) and [CSV](../../app/Http/Controllers/MailCenter/ContactCsvController.php) | [MailCenterLibraryTest](../../tests/Feature/MailCenterLibraryTest.php) and [delivery tests](../../tests/Feature/MailCenterDeliveryTest.php) | Encrypted entries, duplicate checks, consent, and CSV verified | Account-wide contact search and correspondence history pending. |
| MC-17-12 | قوائم الاستبعاد. [§](ENGINEERING-MISSION.md#L509) | Required | IN PROGRESS | [Library controller](../../app/Http/Controllers/MailCenter/LibraryController.php) and [CSV](../../app/Http/Controllers/MailCenter/ContactCsvController.php) | [MailCenterLibraryTest](../../tests/Feature/MailCenterLibraryTest.php) and [delivery tests](../../tests/Feature/MailCenterDeliveryTest.php) | Encrypted entries, duplicate checks, consent, and CSV verified | Account-wide contact search and correspondence history pending. |
| MC-17-13 | إدارة الموافقات عند استخدام المراسلات التسويقية. [§](ENGINEERING-MISSION.md#L510) | Required | IN PROGRESS | [Library controller](../../app/Http/Controllers/MailCenter/LibraryController.php) and [CSV](../../app/Http/Controllers/MailCenter/ContactCsvController.php) | [MailCenterLibraryTest](../../tests/Feature/MailCenterLibraryTest.php) and [delivery tests](../../tests/Feature/MailCenterDeliveryTest.php) | Encrypted entries, duplicate checks, consent, and CSV verified | Account-wide contact search and correspondence history pending. |
| MC-17-14 | لا تستخدم قوائم بريدية غير مصرح بها. [§](ENGINEERING-MISSION.md#L512) | Required | NOT STARTED | — | — | — | — |

## 18. مكتبة القوالب والتوقيعات

| Criterion ID | Requirement | Priority | Implementation Status | Source Code Reference | Test Reference | Verification Evidence | Known Limitations |
| --- | --- | --- | --- | --- | --- | --- | --- |
| MC-18-01 | التجارية. [§](ENGINEERING-MISSION.md#L520) | Required | VERIFIED | [English templates](../../lang/en/mail_templates.php), [Arabic templates](../../lang/ar/mail_templates.php), [Template library](../../resources/js/pages/admin/mail-center/library.tsx), [Library controller](../../app/Http/Controllers/MailCenter/LibraryController.php) | [Library tests](../../tests/Feature/MailCenterLibraryTest.php), [Chromium flow](../../tests/visual/mail-center-drafts.spec.ts) | The library checks cover both locales and all category keys, including the [Standalone catalog](TEMPLATES-ACCEPTANCE.md#standalone-21-catalog). | — |
| MC-18-02 | الشخصية. [§](ENGINEERING-MISSION.md#L521) | Required | VERIFIED | [English templates](../../lang/en/mail_templates.php), [Arabic templates](../../lang/ar/mail_templates.php), [Template library](../../resources/js/pages/admin/mail-center/library.tsx), [Library controller](../../app/Http/Controllers/MailCenter/LibraryController.php) | [Library tests](../../tests/Feature/MailCenterLibraryTest.php), [Chromium flow](../../tests/visual/mail-center-drafts.spec.ts) | The library checks cover both locales and all category keys, including the [Standalone catalog](TEMPLATES-ACCEPTANCE.md#standalone-21-catalog). | — |
| MC-18-03 | العلمية. [§](ENGINEERING-MISSION.md#L522) | Required | VERIFIED | [English templates](../../lang/en/mail_templates.php), [Arabic templates](../../lang/ar/mail_templates.php), [Template library](../../resources/js/pages/admin/mail-center/library.tsx), [Library controller](../../app/Http/Controllers/MailCenter/LibraryController.php) | [Library tests](../../tests/Feature/MailCenterLibraryTest.php), [Chromium flow](../../tests/visual/mail-center-drafts.spec.ts) | The library checks cover both locales and all category keys, including the [Standalone catalog](TEMPLATES-ACCEPTANCE.md#standalone-21-catalog). | — |
| MC-18-04 | البحثية. [§](ENGINEERING-MISSION.md#L523) | Required | VERIFIED | [English templates](../../lang/en/mail_templates.php), [Arabic templates](../../lang/ar/mail_templates.php), [Template library](../../resources/js/pages/admin/mail-center/library.tsx), [Library controller](../../app/Http/Controllers/MailCenter/LibraryController.php) | [Library tests](../../tests/Feature/MailCenterLibraryTest.php), [Chromium flow](../../tests/visual/mail-center-drafts.spec.ts) | The library checks cover both locales and all category keys, including the [Standalone catalog](TEMPLATES-ACCEPTANCE.md#standalone-21-catalog). | — |
| MC-18-05 | الأكاديمية. [§](ENGINEERING-MISSION.md#L524) | Required | VERIFIED | [English templates](../../lang/en/mail_templates.php), [Arabic templates](../../lang/ar/mail_templates.php), [Template library](../../resources/js/pages/admin/mail-center/library.tsx), [Library controller](../../app/Http/Controllers/MailCenter/LibraryController.php) | [Library tests](../../tests/Feature/MailCenterLibraryTest.php), [Chromium flow](../../tests/visual/mail-center-drafts.spec.ts) | The library checks cover both locales and all category keys, including the [Standalone catalog](TEMPLATES-ACCEPTANCE.md#standalone-21-catalog). | — |
| MC-18-06 | الشراكات. [§](ENGINEERING-MISSION.md#L525) | Required | VERIFIED | [English templates](../../lang/en/mail_templates.php), [Arabic templates](../../lang/ar/mail_templates.php), [Template library](../../resources/js/pages/admin/mail-center/library.tsx), [Library controller](../../app/Http/Controllers/MailCenter/LibraryController.php) | [Library tests](../../tests/Feature/MailCenterLibraryTest.php), [Chromium flow](../../tests/visual/mail-center-drafts.spec.ts) | The library checks cover both locales and all category keys, including the [Standalone catalog](TEMPLATES-ACCEPTANCE.md#standalone-21-catalog). | — |
| MC-18-07 | الدعم الفني. [§](ENGINEERING-MISSION.md#L526) | Required | VERIFIED | [English templates](../../lang/en/mail_templates.php), [Arabic templates](../../lang/ar/mail_templates.php), [Template library](../../resources/js/pages/admin/mail-center/library.tsx), [Library controller](../../app/Http/Controllers/MailCenter/LibraryController.php) | [Library tests](../../tests/Feature/MailCenterLibraryTest.php), [Chromium flow](../../tests/visual/mail-center-drafts.spec.ts) | The library checks cover both locales and all category keys, including the [Standalone catalog](TEMPLATES-ACCEPTANCE.md#standalone-21-catalog). | — |
| MC-18-08 | طلب التعاون. [§](ENGINEERING-MISSION.md#L527) | Required | VERIFIED | [English templates](../../lang/en/mail_templates.php), [Arabic templates](../../lang/ar/mail_templates.php), [Template library](../../resources/js/pages/admin/mail-center/library.tsx), [Library controller](../../app/Http/Controllers/MailCenter/LibraryController.php) | [Library tests](../../tests/Feature/MailCenterLibraryTest.php), [Chromium flow](../../tests/visual/mail-center-drafts.spec.ts) | The library checks cover both locales and all category keys, including the [Standalone catalog](TEMPLATES-ACCEPTANCE.md#standalone-21-catalog). | — |
| MC-18-09 | المتابعة. [§](ENGINEERING-MISSION.md#L528) | Required | VERIFIED | [English templates](../../lang/en/mail_templates.php), [Arabic templates](../../lang/ar/mail_templates.php), [Template library](../../resources/js/pages/admin/mail-center/library.tsx), [Library controller](../../app/Http/Controllers/MailCenter/LibraryController.php) | [Library tests](../../tests/Feature/MailCenterLibraryTest.php), [Chromium flow](../../tests/visual/mail-center-drafts.spec.ts) | The library checks cover both locales and all category keys, including the [Standalone catalog](TEMPLATES-ACCEPTANCE.md#standalone-21-catalog). | — |
| MC-18-10 | الاجتماعات. [§](ENGINEERING-MISSION.md#L529) | Required | VERIFIED | [English templates](../../lang/en/mail_templates.php), [Arabic templates](../../lang/ar/mail_templates.php), [Template library](../../resources/js/pages/admin/mail-center/library.tsx), [Library controller](../../app/Http/Controllers/MailCenter/LibraryController.php) | [Library tests](../../tests/Feature/MailCenterLibraryTest.php), [Chromium flow](../../tests/visual/mail-center-drafts.spec.ts) | The library checks cover both locales and all category keys, including the [Standalone catalog](TEMPLATES-ACCEPTANCE.md#standalone-21-catalog). | — |
| MC-18-11 | التواصل مع الجامعات. [§](ENGINEERING-MISSION.md#L530) | Required | VERIFIED | [English templates](../../lang/en/mail_templates.php), [Arabic templates](../../lang/ar/mail_templates.php), [Template library](../../resources/js/pages/admin/mail-center/library.tsx), [Library controller](../../app/Http/Controllers/MailCenter/LibraryController.php) | [Library tests](../../tests/Feature/MailCenterLibraryTest.php), [Chromium flow](../../tests/visual/mail-center-drafts.spec.ts) | The library checks cover both locales and all category keys, including the [Standalone catalog](TEMPLATES-ACCEPTANCE.md#standalone-21-catalog). | — |
| MC-18-12 | التواصل مع مراكز الأبحاث. [§](ENGINEERING-MISSION.md#L531) | Required | VERIFIED | [English templates](../../lang/en/mail_templates.php), [Arabic templates](../../lang/ar/mail_templates.php), [Template library](../../resources/js/pages/admin/mail-center/library.tsx), [Library controller](../../app/Http/Controllers/MailCenter/LibraryController.php) | [Library tests](../../tests/Feature/MailCenterLibraryTest.php), [Chromium flow](../../tests/visual/mail-center-drafts.spec.ts) | The library checks cover both locales and all category keys, including the [Standalone catalog](TEMPLATES-ACCEPTANCE.md#standalone-21-catalog). | — |
| MC-18-13 | التواصل مع المؤسسات الدولية. [§](ENGINEERING-MISSION.md#L532) | Required | VERIFIED | [English templates](../../lang/en/mail_templates.php), [Arabic templates](../../lang/ar/mail_templates.php), [Template library](../../resources/js/pages/admin/mail-center/library.tsx), [Library controller](../../app/Http/Controllers/MailCenter/LibraryController.php) | [Library tests](../../tests/Feature/MailCenterLibraryTest.php), [Chromium flow](../../tests/visual/mail-center-drafts.spec.ts) | The library checks cover both locales and all category keys, including the [Standalone catalog](TEMPLATES-ACCEPTANCE.md#standalone-21-catalog). | — |
| MC-18-14 | توقيعات متعددة. [§](ENGINEERING-MISSION.md#L536) | Required | NOT STARTED | — | — | — | — |
| MC-18-15 | توقيع مستقل لكل هوية. [§](ENGINEERING-MISSION.md#L537) | Required | VERIFIED | [Sender identities](../../app/Http/Controllers/MailCenter/IdentityController.php), [Privacy preview](../../app/MailCenter/Composition/DraftPrivacy.php) | [Identity tests](../../tests/Feature/MailCenterIdentityTest.php), [Delivery tests](../../tests/Feature/MailCenterDeliveryTest.php) | Signatures belong to individual sending identities. The selected identity determines the queued signature. | — |
| MC-18-16 | توقيعات عربية وإنجليزية. [§](ENGINEERING-MISSION.md#L538) | Required | NOT STARTED | — | — | — | — |
| MC-18-17 | الصور والشعارات الاختيارية. [§](ENGINEERING-MISSION.md#L539) | Required | NOT STARTED | — | — | — | — |
| MC-18-18 | معاينة التوقيع. [§](ENGINEERING-MISSION.md#L540) | Required | VERIFIED | [Sender identities](../../app/Http/Controllers/MailCenter/IdentityController.php), [Privacy preview](../../app/MailCenter/Composition/DraftPrivacy.php) | [Identity tests](../../tests/Feature/MailCenterIdentityTest.php), [Delivery tests](../../tests/Feature/MailCenterDeliveryTest.php) | The privacy preview displays the selected sender signature and applies the same secret redaction rules. | — |
| MC-18-19 | لا تضف هوية NEXVARY أو شعارها إلا باختيار المستخدم. [§](ENGINEERING-MISSION.md#L542) | Required | NOT STARTED | — | — | — | — |

## 19. مساعد الذكاء الاصطناعي

| Criterion ID | Requirement | Priority | Implementation Status | Source Code Reference | Test Reference | Verification Evidence | Known Limitations |
| --- | --- | --- | --- | --- | --- | --- | --- |
| MC-19-01 | NEXVARY AI Mail Assistant [§](ENGINEERING-MISSION.md#L550) | Required | NOT STARTED | — | — | — | — |
| MC-19-02 | كتابة الرسائل. [§](ENGINEERING-MISSION.md#L554) | Required | NOT STARTED | — | — | — | — |
| MC-19-03 | تحسين الصياغة. [§](ENGINEERING-MISSION.md#L555) | Required | NOT STARTED | — | — | — | — |
| MC-19-04 | التدقيق الإملائي. [§](ENGINEERING-MISSION.md#L556) | Required | NOT STARTED | — | — | — | — |
| MC-19-05 | التدقيق النحوي. [§](ENGINEERING-MISSION.md#L557) | Required | NOT STARTED | — | — | — | — |
| MC-19-06 | الترجمة. [§](ENGINEERING-MISSION.md#L558) | Required | NOT STARTED | — | — | — | — |
| MC-19-07 | تحسين النبرة. [§](ENGINEERING-MISSION.md#L559) | Required | NOT STARTED | — | — | — | — |
| MC-19-08 | كتابة الردود. [§](ENGINEERING-MISSION.md#L560) | Required | NOT STARTED | — | — | — | — |
| MC-19-09 | تلخيص الرسائل. [§](ENGINEERING-MISSION.md#L561) | Required | NOT STARTED | — | — | — | — |
| MC-19-10 | اقتراح العناوين. [§](ENGINEERING-MISSION.md#L562) | Required | NOT STARTED | — | — | — | — |
| MC-19-11 | إعداد المراسلات العلمية. [§](ENGINEERING-MISSION.md#L563) | Required | NOT STARTED | — | — | — | — |
| MC-19-12 | إعداد المراسلات التجارية. [§](ENGINEERING-MISSION.md#L564) | Required | NOT STARTED | — | — | — | — |
| MC-19-13 | اختصار الرسائل. [§](ENGINEERING-MISSION.md#L565) | Required | NOT STARTED | — | — | — | — |
| MC-19-14 | إعادة صياغة المحتوى. [§](ENGINEERING-MISSION.md#L566) | Required | NOT STARTED | — | — | — | — |
| MC-19-15 | تحويل الرسائل إلى صياغة رسمية. [§](ENGINEERING-MISSION.md#L567) | Required | NOT STARTED | — | — | — | — |
| MC-19-16 | اكتشاف المعلومات الحساسة. [§](ENGINEERING-MISSION.md#L568) | Required | NOT STARTED | — | — | — | — |
| MC-19-17 | اقتراح قوالب مناسبة. [§](ENGINEERING-MISSION.md#L569) | Required | NOT STARTED | — | — | — | — |
| MC-19-18 | يجب استخدام إعدادات الذكاء الاصطناعي الحالية للموقع إن كانت متاحة ومناسبة. [§](ENGINEERING-MISSION.md#L571) | Required | NOT STARTED | — | — | — | — |
| MC-19-19 | لا تفعل خدمات مدفوعة دون موافقة المالك. [§](ENGINEERING-MISSION.md#L573) | Required | NOT STARTED | — | — | — | — |
| MC-19-20 | لا تسمح للذكاء الاصطناعي بإرسال الرسائل بصورة مستقلة دون إجراء واضح ومصرح به من المستخدم. [§](ENGINEERING-MISSION.md#L575) | Required | NOT STARTED | — | — | — | — |
| MC-19-21 | لا ترسل محتوى المراسلات إلى مزود ذكاء اصطناعي خارجي دون إعداد وموافقة واضحة. [§](ENGINEERING-MISSION.md#L577) | Required | NOT STARTED | — | — | — | — |

## 20. مركز التحقق من نطاقات البريد

| Criterion ID | Requirement | Priority | Implementation Status | Source Code Reference | Test Reference | Verification Evidence | Known Limitations |
| --- | --- | --- | --- | --- | --- | --- | --- |
| MC-20-01 | SPF. [§](ENGINEERING-MISSION.md#L585) | Required | IN PROGRESS | [DNS diagnostics](../../app/MailCenter/Domains) | [MailCenterDomainTest](../../tests/Feature/MailCenterDomainTest.php) | Native resolver implementation and mocked success/failure tests | Live lookup unverified. SMTP TLS and actual authenticated-message alignment pending. |
| MC-20-02 | DKIM. [§](ENGINEERING-MISSION.md#L586) | Required | IN PROGRESS | [DNS diagnostics](../../app/MailCenter/Domains) | [MailCenterDomainTest](../../tests/Feature/MailCenterDomainTest.php) | Native resolver implementation and mocked success/failure tests | Live lookup unverified. SMTP TLS and actual authenticated-message alignment pending. |
| MC-20-03 | DMARC. [§](ENGINEERING-MISSION.md#L587) | Required | IN PROGRESS | [DNS diagnostics](../../app/MailCenter/Domains) | [MailCenterDomainTest](../../tests/Feature/MailCenterDomainTest.php) | Native resolver implementation and mocked success/failure tests | Live lookup unverified. SMTP TLS and actual authenticated-message alignment pending. |
| MC-20-04 | MX Records. [§](ENGINEERING-MISSION.md#L588) | Required | IN PROGRESS | [DNS diagnostics](../../app/MailCenter/Domains) | [MailCenterDomainTest](../../tests/Feature/MailCenterDomainTest.php) | Native resolver implementation and mocked success/failure tests | Live lookup unverified. SMTP TLS and actual authenticated-message alignment pending. |
| MC-20-05 | DNS Verification. [§](ENGINEERING-MISSION.md#L589) | Required | IN PROGRESS | [DNS diagnostics](../../app/MailCenter/Domains) | [MailCenterDomainTest](../../tests/Feature/MailCenterDomainTest.php) | Native resolver implementation and mocked success/failure tests | Live lookup unverified. SMTP TLS and actual authenticated-message alignment pending. |
| MC-20-06 | Sender Authentication. [§](ENGINEERING-MISSION.md#L590) | Required | NOT STARTED | — | — | — | — |
| MC-20-07 | Return-Path Alignment. [§](ENGINEERING-MISSION.md#L591) | Required | NOT STARTED | — | — | — | — |
| MC-20-08 | TLS Availability. [§](ENGINEERING-MISSION.md#L592) | Required | NOT STARTED | — | — | — | — |
| MC-20-09 | حالة كل سجل. [§](ENGINEERING-MISSION.md#L596) | Required | NOT STARTED | — | — | — | — |
| MC-20-10 | المشكلات المكتشفة. [§](ENGINEERING-MISSION.md#L597) | Required | NOT STARTED | — | — | — | — |
| MC-20-11 | أسباب الفشل. [§](ENGINEERING-MISSION.md#L598) | Required | NOT STARTED | — | — | — | — |
| MC-20-12 | التوصيات الفنية. [§](ENGINEERING-MISSION.md#L599) | Required | NOT STARTED | — | — | — | — |
| MC-20-13 | تعليمات الإعداد. [§](ENGINEERING-MISSION.md#L600) | Required | NOT STARTED | — | — | — | — |
| MC-20-14 | استخدم نتائج فحص حقيقية. [§](ENGINEERING-MISSION.md#L602) | Required | IN PROGRESS | [DNS diagnostics](../../app/MailCenter/Domains) | [MailCenterDomainTest](../../tests/Feature/MailCenterDomainTest.php) | Native resolver implementation and mocked success/failure tests | Live lookup unverified. SMTP TLS and actual authenticated-message alignment pending. |
| MC-20-15 | لا تدّعِ ضمان وصول الرسائل إلى Inbox أو تجاوز مرشحات Spam. [§](ENGINEERING-MISSION.md#L604) | Required | NOT STARTED | — | — | — | — |

## 21. لوحة الإحصائيات الذكية

| Criterion ID | Requirement | Priority | Implementation Status | Source Code Reference | Test Reference | Verification Evidence | Known Limitations |
| --- | --- | --- | --- | --- | --- | --- | --- |
| MC-21-01 | إجمالي الرسائل. [§](ENGINEERING-MISSION.md#L612) | Required | IN PROGRESS | [Statistics](../../app/Http/Controllers/MailCenter/DashboardController.php) | [MailCenterDashboardTest](../../tests/Feature/MailCenterDashboardTest.php) | Owner scope and accurate local counts verified, with recent inbox chart | Live quotas, bounces, notification center and service monitoring pending. |
| MC-21-02 | الرسائل المرسلة. [§](ENGINEERING-MISSION.md#L613) | Required | IN PROGRESS | [Statistics](../../app/Http/Controllers/MailCenter/DashboardController.php) | [MailCenterDashboardTest](../../tests/Feature/MailCenterDashboardTest.php) | Owner scope and accurate local counts verified, with recent inbox chart | Live quotas, bounces, notification center and service monitoring pending. |
| MC-21-03 | الرسائل المستلمة. [§](ENGINEERING-MISSION.md#L614) | Required | IN PROGRESS | [Statistics](../../app/Http/Controllers/MailCenter/DashboardController.php) | [MailCenterDashboardTest](../../tests/Feature/MailCenterDashboardTest.php) | Owner scope and accurate local counts verified, with recent inbox chart | Live quotas, bounces, notification center and service monitoring pending. |
| MC-21-04 | الرسائل المجدولة. [§](ENGINEERING-MISSION.md#L615) | Required | IN PROGRESS | [Statistics](../../app/Http/Controllers/MailCenter/DashboardController.php) | [MailCenterDashboardTest](../../tests/Feature/MailCenterDashboardTest.php) | Owner scope and accurate local counts verified, with recent inbox chart | Live quotas, bounces, notification center and service monitoring pending. |
| MC-21-05 | الرسائل الفاشلة. [§](ENGINEERING-MISSION.md#L616) | Required | IN PROGRESS | [Statistics](../../app/Http/Controllers/MailCenter/DashboardController.php) | [MailCenterDashboardTest](../../tests/Feature/MailCenterDashboardTest.php) | Owner scope and accurate local counts verified, with recent inbox chart | Live quotas, bounces, notification center and service monitoring pending. |
| MC-21-06 | الرسائل المرتدة. [§](ENGINEERING-MISSION.md#L617) | Required | NOT STARTED | — | — | — | — |
| MC-21-07 | الرسائل غير المقروءة. [§](ENGINEERING-MISSION.md#L618) | Required | IN PROGRESS | [Statistics](../../app/Http/Controllers/MailCenter/DashboardController.php) | [MailCenterDashboardTest](../../tests/Feature/MailCenterDashboardTest.php) | Owner scope and accurate local counts verified, with recent inbox chart | Live quotas, bounces, notification center and service monitoring pending. |
| MC-21-08 | الحسابات المتصلة. [§](ENGINEERING-MISSION.md#L619) | Required | IN PROGRESS | [Statistics](../../app/Http/Controllers/MailCenter/DashboardController.php) | [MailCenterDashboardTest](../../tests/Feature/MailCenterDashboardTest.php) | Owner scope and accurate local counts verified, with recent inbox chart | Live quotas, bounces, notification center and service monitoring pending. |
| MC-21-09 | حالة مزودي البريد. [§](ENGINEERING-MISSION.md#L620) | Required | IN PROGRESS | [Statistics](../../app/Http/Controllers/MailCenter/DashboardController.php) | [MailCenterDashboardTest](../../tests/Feature/MailCenterDashboardTest.php) | Owner scope and accurate local counts verified, with recent inbox chart | Live quotas, bounces, notification center and service monitoring pending. |
| MC-21-10 | استهلاك حدود الإرسال. [§](ENGINEERING-MISSION.md#L621) | Required | NOT STARTED | — | — | — | — |
| MC-21-11 | أخطاء المصادقة. [§](ENGINEERING-MISSION.md#L622) | Required | NOT STARTED | — | — | — | — |
| MC-21-12 | أخطاء المزامنة. [§](ENGINEERING-MISSION.md#L623) | Required | NOT STARTED | — | — | — | — |
| MC-21-13 | مؤشرات أداء النظام. [§](ENGINEERING-MISSION.md#L624) | Required | NOT STARTED | — | — | — | — |
| MC-21-14 | آخر الأنشطة. [§](ENGINEERING-MISSION.md#L625) | Required | NOT STARTED | — | — | — | — |
| MC-21-15 | حالة الخدمات. [§](ENGINEERING-MISSION.md#L626) | Required | NOT STARTED | — | — | — | — |
| MC-21-16 | استخدم رسومًا بيانية احترافية ومؤشرات حقيقية. [§](ENGINEERING-MISSION.md#L628) | Required | IN PROGRESS | [Statistics](../../app/Http/Controllers/MailCenter/DashboardController.php) | [MailCenterDashboardTest](../../tests/Feature/MailCenterDashboardTest.php) | Owner scope and accurate local counts verified, with recent inbox chart | Live quotas, bounces, notification center and service monitoring pending. |
| MC-21-17 | لا تستخدم بيانات وهمية في الإنتاج. [§](ENGINEERING-MISSION.md#L630) | Required | NOT STARTED | — | — | — | — |
| MC-21-18 | تعطيل تقنيات تتبع فتح الرسائل والنقرات افتراضيًا. [§](ENGINEERING-MISSION.md#L632) | Required | NOT STARTED | — | — | — | — |

## 22. نظام التصميم الاحترافي

| Criterion ID | Requirement | Priority | Implementation Status | Source Code Reference | Test Reference | Verification Evidence | Known Limitations |
| --- | --- | --- | --- | --- | --- | --- | --- |
| MC-22-01 | يجب أن تكون واجهة NEXVARY Mail Center بمستوى منصات Enterprise SaaS العالمية. [§](ENGINEERING-MISSION.md#L638) | Required | NOT STARTED | — | — | — | — |
| MC-22-02 | استخدم تصميمًا عصريًا وفاخرًا ومتناسقًا مع لوحة تحكم NEXVARY الحالية. [§](ENGINEERING-MISSION.md#L640) | Required | NOT STARTED | — | — | — | — |
| MC-22-03 | Premium Enterprise UI. [§](ENGINEERING-MISSION.md#L644) | Required | NOT STARTED | — | — | — | — |
| MC-22-04 | Modern SaaS Design. [§](ENGINEERING-MISSION.md#L645) | Required | NOT STARTED | — | — | — | — |
| MC-22-05 | Professional Typography. [§](ENGINEERING-MISSION.md#L646) | Required | NOT STARTED | — | — | — | — |
| MC-22-06 | Consistent Design System. [§](ENGINEERING-MISSION.md#L647) | Required | NOT STARTED | — | — | — | — |
| MC-22-07 | Light Mode. [§](ENGINEERING-MISSION.md#L648) | Required | IN PROGRESS | [Design system](UI-DESIGN-SYSTEM.md) and [assets](ASSET-LICENSES.md) | [Chromium and axe](../../tests/visual/mail-center-drafts.spec.ts) | Arabic composer is checked in both themes and the chosen theme persists | Broader workflow and official provider branding remain pending. |
| MC-22-08 | Dark Mode. [§](ENGINEERING-MISSION.md#L649) | Required | IN PROGRESS | [Design system](UI-DESIGN-SYSTEM.md) and [assets](ASSET-LICENSES.md) | [Chromium and axe](../../tests/visual/mail-center-drafts.spec.ts) | Arabic composer is checked in both themes and the chosen theme persists | Broader workflow and official provider branding remain pending. |
| MC-22-09 | Responsive Layout. [§](ENGINEERING-MISSION.md#L650) | Required | IN PROGRESS | [Draft editor](../../resources/js/pages/admin/mail-center/drafts.tsx) | [Browser draft test](../../tests/visual/mail-center-drafts.spec.ts) | Desktop and Android Chromium draft scenarios passed | Mail Center-wide browser coverage pending |
| MC-22-10 | Mobile Optimization. [§](ENGINEERING-MISSION.md#L651) | Required | NOT STARTED | — | — | — | — |
| MC-22-11 | Tablet Optimization. [§](ENGINEERING-MISSION.md#L652) | Required | NOT STARTED | — | — | — | — |
| MC-22-12 | Arabic RTL. [§](ENGINEERING-MISSION.md#L653) | Required | IN PROGRESS | [Draft editor](../../resources/js/pages/admin/mail-center/drafts.tsx) | [Browser draft test](../../tests/visual/mail-center-drafts.spec.ts) | Desktop and Android Chromium draft scenarios passed | Mail Center-wide browser coverage pending |
| MC-22-13 | English LTR. [§](ENGINEERING-MISSION.md#L654) | Required | IN PROGRESS | [Draft editor](../../resources/js/pages/admin/mail-center/drafts.tsx) | [Browser draft test](../../tests/visual/mail-center-drafts.spec.ts) | Desktop and Android Chromium draft scenarios passed | Mail Center-wide browser coverage pending |
| MC-22-14 | Accessible Navigation. [§](ENGINEERING-MISSION.md#L655) | Required | NOT STARTED | — | — | — | — |
| MC-22-15 | Keyboard Navigation. [§](ENGINEERING-MISSION.md#L656) | Required | NOT STARTED | — | — | — | — |
| MC-22-16 | Smooth Transitions. [§](ENGINEERING-MISSION.md#L657) | Required | NOT STARTED | — | — | — | — |
| MC-22-17 | Professional Tooltips. [§](ENGINEERING-MISSION.md#L658) | Required | NOT STARTED | — | — | — | — |
| MC-22-18 | Skeleton Loading. [§](ENGINEERING-MISSION.md#L659) | Required | NOT STARTED | — | — | — | — |
| MC-22-19 | Empty States. [§](ENGINEERING-MISSION.md#L660) | Required | NOT STARTED | — | — | — | — |
| MC-22-20 | Error States. [§](ENGINEERING-MISSION.md#L661) | Required | NOT STARTED | — | — | — | — |
| MC-22-21 | Toast Notifications. [§](ENGINEERING-MISSION.md#L662) | Required | NOT STARTED | — | — | — | — |
| MC-22-22 | Context Menus. [§](ENGINEERING-MISSION.md#L663) | Required | NOT STARTED | — | — | — | — |
| MC-22-23 | Confirmation Dialogs. [§](ENGINEERING-MISSION.md#L664) | Required | NOT STARTED | — | — | — | — |
| MC-22-24 | Accessible Color Contrast. [§](ENGINEERING-MISSION.md#L665) | Required | NOT STARTED | — | — | — | — |
| MC-22-25 | يجب دعم اللغة العربية دعمًا كاملًا وليس جزئيًا. [§](ENGINEERING-MISSION.md#L667) | Required | NOT STARTED | — | — | — | — |
| MC-22-26 | لا تستخدم واجهات عشوائية أو بدائية أو غير متناسقة. [§](ENGINEERING-MISSION.md#L669) | Required | NOT STARTED | — | — | — | — |

## 23. الأيقونات الحقيقية والملونة والشعارات الرسمية

| Criterion ID | Requirement | Priority | Implementation Status | Source Code Reference | Test Reference | Verification Evidence | Known Limitations |
| --- | --- | --- | --- | --- | --- | --- | --- |
| MC-23-01 | هذا متطلب تصميمي إلزامي. [§](ENGINEERING-MISSION.md#L675) | Required | NOT STARTED | — | — | — | — |
| MC-23-02 | يجب استخدام أيقونات احترافية جاهزة ومرخصة وعالية الجودة، وليس رسومات يدوية أو رموز Emoji أو أشكال بدائية أو أيقونات مولدة عشوائيًا. [§](ENGINEERING-MISSION.md#L677) | Required | IN PROGRESS | [Local Fluent assets](../../public/assets/mail-center) | [Browser checks](../../tests/visual/mail-center-drafts.spec.ts) | Thirteen local color SVGs with pinned source and MIT license | Official provider marks and remaining module surfaces pending. |
| MC-23-03 | Fluent UI System Icons — Color. [§](ENGINEERING-MISSION.md#L681) | Required | IN PROGRESS | [Local Fluent assets](../../public/assets/mail-center) | [Browser checks](../../tests/visual/mail-center-drafts.spec.ts) | Thirteen local color SVGs with pinned source and MIT license | Official provider marks and remaining module surfaces pending. |
| MC-23-04 | Iconify. [§](ENGINEERING-MISSION.md#L682) | Required | NOT STARTED | — | — | — | — |
| MC-23-05 | Material Icons / Material Symbols. [§](ENGINEERING-MISSION.md#L683) | Required | NOT STARTED | — | — | — | — |
| MC-23-06 | Font Awesome عند ملاءمته. [§](ENGINEERING-MISSION.md#L684) | Required | NOT STARTED | — | — | — | — |
| MC-23-07 | Simple Icons للشعارات المتاحة وفق شروط العلامة التجارية. [§](ENGINEERING-MISSION.md#L685) | Required | NOT STARTED | — | — | — | — |
| MC-23-08 | يفضل استخدام أصول SVG الرسمية أو ملفات PNG عالية الدقة عند الحاجة. [§](ENGINEERING-MISSION.md#L687) | Required | IN PROGRESS | [Local Fluent assets](../../public/assets/mail-center) | [Browser checks](../../tests/visual/mail-center-drafts.spec.ts) | Thirteen local color SVGs with pinned source and MIT license | Official provider marks and remaining module surfaces pending. |
| MC-23-09 | Gmail. [§](ENGINEERING-MISSION.md#L693) | Required | BLOCKED | [Asset guidance](ASSET-LICENSES.md) | — | Provider names displayed | Approved brand assets and permission for this usage pending. |
| MC-23-10 | Google Workspace. [§](ENGINEERING-MISSION.md#L694) | Required | BLOCKED | [Asset guidance](ASSET-LICENSES.md) | — | Provider names displayed | Approved brand assets and permission for this usage pending. |
| MC-23-11 | Microsoft Outlook. [§](ENGINEERING-MISSION.md#L695) | Required | BLOCKED | [Asset guidance](ASSET-LICENSES.md) | — | Provider names displayed | Approved brand assets and permission for this usage pending. |
| MC-23-12 | Microsoft 365. [§](ENGINEERING-MISSION.md#L696) | Required | BLOCKED | [Asset guidance](ASSET-LICENSES.md) | — | Provider names displayed | Approved brand assets and permission for this usage pending. |
| MC-23-13 | Microsoft Exchange. [§](ENGINEERING-MISSION.md#L697) | Required | BLOCKED | [Asset guidance](ASSET-LICENSES.md) | — | Provider names displayed | Approved brand assets and permission for this usage pending. |
| MC-23-14 | Amazon Web Services. [§](ENGINEERING-MISSION.md#L698) | Required | NOT STARTED | — | — | — | — |
| MC-23-15 | Amazon SES عند توفر أصل رسمي مناسب. [§](ENGINEERING-MISSION.md#L699) | Required | NOT STARTED | — | — | — | — |
| MC-23-16 | Zoho Mail. [§](ENGINEERING-MISSION.md#L700) | Required | NOT STARTED | — | — | — | — |
| MC-23-17 | Mailgun. [§](ENGINEERING-MISSION.md#L701) | Required | NOT STARTED | — | — | — | — |
| MC-23-18 | Brevo. [§](ENGINEERING-MISSION.md#L702) | Required | NOT STARTED | — | — | — | — |
| MC-23-19 | Postmark. [§](ENGINEERING-MISSION.md#L703) | Required | NOT STARTED | — | — | — | — |
| MC-23-20 | Resend. [§](ENGINEERING-MISSION.md#L704) | Required | NOT STARTED | — | — | — | — |
| MC-23-21 | لا تستبدل الشعارات الرسمية بأيقونات مرسومة يدويًا. [§](ENGINEERING-MISSION.md#L706) | Required | NOT STARTED | — | — | — | — |
| MC-23-22 | لا تخترع شعارًا لخدمة لا يتوفر لها أصل رسمي. [§](ENGINEERING-MISSION.md#L708) | Required | NOT STARTED | — | — | — | — |
| MC-23-23 | التزم بقواعد استخدام العلامات التجارية والتراخيص الخاصة بكل أصل. [§](ENGINEERING-MISSION.md#L710) | Required | NOT STARTED | — | — | — | — |
| MC-23-24 | Inbox. [§](ENGINEERING-MISSION.md#L716) | Required | NOT STARTED | — | — | — | — |
| MC-23-25 | Sent. [§](ENGINEERING-MISSION.md#L717) | Required | IN PROGRESS | [Delivery views](../../resources/js/pages/admin/mail-center/outbox.tsx) | [MailCenterDeliveryTest](../../tests/Feature/MailCenterDeliveryTest.php) | Provider-accepted and owner-scheduled messages separated with local scope | Provider folder synchronization and external validation pending. |
| MC-23-26 | Drafts. [§](ENGINEERING-MISSION.md#L718) | Required | NOT STARTED | — | — | — | — |
| MC-23-27 | Outbox. [§](ENGINEERING-MISSION.md#L719) | Required | NOT STARTED | — | — | — | — |
| MC-23-28 | Scheduled. [§](ENGINEERING-MISSION.md#L720) | Required | IN PROGRESS | [Delivery views](../../resources/js/pages/admin/mail-center/outbox.tsx) | [MailCenterDeliveryTest](../../tests/Feature/MailCenterDeliveryTest.php) | Provider-accepted and owner-scheduled messages separated with local scope | Provider folder synchronization and external validation pending. |
| MC-23-29 | Contacts. [§](ENGINEERING-MISSION.md#L721) | Required | NOT STARTED | — | — | — | — |
| MC-23-30 | Attachments. [§](ENGINEERING-MISSION.md#L722) | Required | NOT STARTED | — | — | — | — |
| MC-23-31 | Archive. [§](ENGINEERING-MISSION.md#L723) | Required | NOT STARTED | — | — | — | — |
| MC-23-32 | Spam. [§](ENGINEERING-MISSION.md#L724) | Required | NOT STARTED | — | — | — | — |
| MC-23-33 | Trash. [§](ENGINEERING-MISSION.md#L725) | Required | NOT STARTED | — | — | — | — |
| MC-23-34 | Security. [§](ENGINEERING-MISSION.md#L726) | Required | NOT STARTED | — | — | — | — |
| MC-23-35 | Privacy. [§](ENGINEERING-MISSION.md#L727) | Required | NOT STARTED | — | — | — | — |
| MC-23-36 | Analytics. [§](ENGINEERING-MISSION.md#L728) | Required | NOT STARTED | — | — | — | — |
| MC-23-37 | Settings. [§](ENGINEERING-MISSION.md#L729) | Required | NOT STARTED | — | — | — | — |
| MC-23-38 | Notifications. [§](ENGINEERING-MISSION.md#L730) | Required | NOT STARTED | — | — | — | — |
| MC-23-39 | AI Assistant. [§](ENGINEERING-MISSION.md#L731) | Required | NOT STARTED | — | — | — | — |
| MC-23-40 | Domains. [§](ENGINEERING-MISSION.md#L732) | Required | NOT STARTED | — | — | — | — |
| MC-23-41 | Account Management. [§](ENGINEERING-MISSION.md#L733) | Required | NOT STARTED | — | — | — | — |
| MC-23-42 | Sender Identities. [§](ENGINEERING-MISSION.md#L734) | Required | NOT STARTED | — | — | — | — |
| MC-23-43 | Email Templates. [§](ENGINEERING-MISSION.md#L735) | Required | NOT STARTED | — | — | — | — |
| MC-23-44 | System Updates. [§](ENGINEERING-MISSION.md#L736) | Required | NOT STARTED | — | — | — | — |
| MC-23-45 | لا تستخدم Emoji بديلًا عن الأيقونات. [§](ENGINEERING-MISSION.md#L738) | Required | NOT STARTED | — | — | — | — |
| MC-23-46 | لا تستخدم أحرفًا أو مربعات ملونة بسيطة بديلًا عن الأصول الرسومية الاحترافية. [§](ENGINEERING-MISSION.md#L740) | Required | NOT STARTED | — | — | — | — |
| MC-23-47 | الأزرق: البريد الوارد والمعلومات. [§](ENGINEERING-MISSION.md#L746) | Required | NOT STARTED | — | — | — | — |
| MC-23-48 | الأخضر: النجاح والرسائل المقبولة. [§](ENGINEERING-MISSION.md#L747) | Required | NOT STARTED | — | — | — | — |
| MC-23-49 | البنفسجي: الذكاء الاصطناعي. [§](ENGINEERING-MISSION.md#L748) | Required | NOT STARTED | — | — | — | — |
| MC-23-50 | البرتقالي: المسودات والجدولة. [§](ENGINEERING-MISSION.md#L749) | Required | NOT STARTED | — | — | — | — |
| MC-23-51 | الأحمر: الأخطاء والتنبيهات. [§](ENGINEERING-MISSION.md#L750) | Required | NOT STARTED | — | — | — | — |
| MC-23-52 | الرمادي: الأرشيف والعناصر غير النشطة. [§](ENGINEERING-MISSION.md#L751) | Required | NOT STARTED | — | — | — | — |
| MC-23-53 | التركوازي: الخصوصية والأمان. [§](ENGINEERING-MISSION.md#L752) | Required | NOT STARTED | — | — | — | — |
| MC-23-54 | لا تعتمد على اللون وحده للتعبير عن الحالات. [§](ENGINEERING-MISSION.md#L754) | Required | NOT STARTED | — | — | — | — |
| MC-23-55 | استخدم النصوص والأيقونات معًا لدعم سهولة الوصول. [§](ENGINEERING-MISSION.md#L756) | Required | NOT STARTED | — | — | — | — |
| MC-23-56 | خزّن الأصول المرخصة داخل المشروع عندما يسمح الترخيص. [§](ENGINEERING-MISSION.md#L760) | Required | NOT STARTED | — | — | — | — |
| MC-23-57 | لا تعتمد على روابط صور خارجية غير مستقرة. [§](ENGINEERING-MISSION.md#L761) | Required | NOT STARTED | — | — | — | — |
| MC-23-58 | لا تستخدم صورًا مقرصنة أو شعارات منخفضة الجودة. [§](ENGINEERING-MISSION.md#L762) | Required | NOT STARTED | — | — | — | — |
| MC-23-59 | لا تستخدم CDN خارجيًا غير ضروري. [§](ENGINEERING-MISSION.md#L763) | Required | NOT STARTED | — | — | — | — |
| MC-23-60 | حسّن أحجام الملفات. [§](ENGINEERING-MISSION.md#L764) | Required | NOT STARTED | — | — | — | — |
| MC-23-61 | حافظ على وضوح الأيقونات في جميع أحجام الشاشات. [§](ENGINEERING-MISSION.md#L765) | Required | NOT STARTED | — | — | — | — |
| MC-23-62 | اختبر الأيقونات في الوضع الليلي والنهاري. [§](ENGINEERING-MISSION.md#L766) | Required | NOT STARTED | — | — | — | — |
| MC-23-63 | وثق مصادر الأصول وتراخيصها. [§](ENGINEERING-MISSION.md#L767) | Required | IN PROGRESS | [Local Fluent assets](../../public/assets/mail-center) | [Browser checks](../../tests/visual/mail-center-drafts.spec.ts) | Thirteen local color SVGs with pinned source and MIT license | Official provider marks and remaining module surfaces pending. |
| MC-23-64 | يجب أن تظهر الأيقونات كأصول رسومية حقيقية عالية الجودة ومتناسقة، وليس كمجرد رسومات خطية عشوائية. [§](ENGINEERING-MISSION.md#L769) | Required | NOT STARTED | — | — | — | — |

## 24. تجربة استخدام لوحة البريد

| Criterion ID | Requirement | Priority | Implementation Status | Source Code Reference | Test Reference | Verification Evidence | Known Limitations |
| --- | --- | --- | --- | --- | --- | --- | --- |
| MC-24-01 | قائمة جانبية للحسابات وصناديق البريد. [§](ENGINEERING-MISSION.md#L777) | Required | NOT STARTED | — | — | — | — |
| MC-24-02 | زر إنشاء رسالة جديدة. [§](ENGINEERING-MISSION.md#L778) | Required | VERIFIED | [Draft editor](../../resources/js/pages/admin/mail-center/drafts.tsx) | [Draft feature tests](../../tests/Feature/MailCenterDraftTest.php), [Chromium flow](../../tests/visual/mail-center-drafts.spec.ts) | New draft opens the mail editor, which can save owner-authored messages. | — |
| MC-24-03 | شريط بحث متقدم. [§](ENGINEERING-MISSION.md#L779) | Required | VERIFIED | [Owner-scoped search](../../app/MailCenter/Mailbox/InboxSearch.php), [Inbox filters](../../resources/js/pages/admin/mail-center/inbox.tsx) | [Search feature tests](../../tests/Feature/MailCenterSearchTest.php), [Chromium flow](../../tests/visual/mail-center-drafts.spec.ts) | Bilingual search form exposes sender, subject, preview and date filters within the Inbox. | — |
| MC-24-04 | قائمة المحادثات. [§](ENGINEERING-MISSION.md#L780) | Required | IN PROGRESS | [Conversation query](../../app/MailCenter/Mailbox/InboxConversation.php), [Message page](../../resources/js/pages/admin/mail-center/message.tsx) | [Message tests](../../tests/Feature/MailCenterMessageTest.php), [Inbox tests](../../tests/Feature/MailCenterInboxTest.php) | Gmail and Graph group cached Inbox messages by provider identifiers within one mailbox. | Full remote conversation history, IMAP threading, and provider mailbox verification remain open. |
| MC-24-05 | لوحة معاينة الرسالة. [§](ENGINEERING-MISSION.md#L781) | Required | NOT STARTED | — | — | — | — |
| MC-24-06 | لوحة اختيار هوية المرسل. [§](ENGINEERING-MISSION.md#L782) | Required | NOT STARTED | — | — | — | — |
| MC-24-07 | مركز الإشعارات. [§](ENGINEERING-MISSION.md#L783) | Required | NOT STARTED | — | — | — | — |
| MC-24-08 | اختصارات الذكاء الاصطناعي. [§](ENGINEERING-MISSION.md#L784) | Required | NOT STARTED | — | — | — | — |
| MC-24-09 | مؤشرات حالة الاتصال. [§](ENGINEERING-MISSION.md#L785) | Required | NOT STARTED | — | — | — | — |
| MC-24-10 | مركز الإعدادات. [§](ENGINEERING-MISSION.md#L786) | Required | NOT STARTED | — | — | — | — |
| MC-24-11 | شريط أدوات للمراسلات. [§](ENGINEERING-MISSION.md#L787) | Required | NOT STARTED | — | — | — | — |
| MC-24-12 | وفر أوضاع عرض متعددة تناسب حجم الشاشة. [§](ENGINEERING-MISSION.md#L789) | Required | NOT STARTED | — | — | — | — |
| MC-24-13 | يجب أن يستطيع المستخدم الانتقال بين الحسابات بسهولة. [§](ENGINEERING-MISSION.md#L791) | Required | VERIFIED | [Unified Inbox](../../resources/js/pages/admin/mail-center/inbox.tsx) | [Inbox tests](../../tests/Feature/MailCenterInboxTest.php), [Chromium flow](../../tests/visual/mail-center-drafts.spec.ts) | The mailbox picker switches between linked mailboxes and the unified inbox. | — |
| MC-24-14 | اعرض شعار كل مزود بجانب حسابه البريدي. [§](ENGINEERING-MISSION.md#L793) | Required | NOT STARTED | — | — | — | — |
| MC-24-15 | اعرض اسم وعنوان الحساب النشط قبل الإرسال لتجنب استخدام هوية غير مقصودة. [§](ENGINEERING-MISSION.md#L795) | Required | VERIFIED | [Sender identities](../../app/Http/Controllers/MailCenter/IdentityController.php), [Privacy preview](../../app/MailCenter/Composition/DraftPrivacy.php) | [Identity tests](../../tests/Feature/MailCenterIdentityTest.php), [Delivery tests](../../tests/Feature/MailCenterDeliveryTest.php) | The confirmation screen shows the selected sender display name and verified mailbox address before queuing. | — |

## 25. الأمن السيبراني

| Criterion ID | Requirement | Priority | Implementation Status | Source Code Reference | Test Reference | Verification Evidence | Known Limitations |
| --- | --- | --- | --- | --- | --- | --- | --- |
| MC-25-01 | Owner-Only Access. [§](ENGINEERING-MISSION.md#L803) | Required | IN PROGRESS | [Draft routes](../../routes/mail-center.php) and [controller](../../app/Http/Controllers/MailCenter/DraftController.php) | [MailCenterDraftTest](../../tests/Feature/MailCenterDraftTest.php) | Draft route, request and session tests passed | Expand across each Mail Center module |
| MC-25-02 | Role-Based Access Control. [§](ENGINEERING-MISSION.md#L804) | Required | IN PROGRESS | [Draft routes](../../routes/mail-center.php) and [controller](../../app/Http/Controllers/MailCenter/DraftController.php) | [MailCenterDraftTest](../../tests/Feature/MailCenterDraftTest.php) | Draft route, request and session tests passed | Expand across each Mail Center module |
| MC-25-03 | Least Privilege. [§](ENGINEERING-MISSION.md#L805) | Required | NOT STARTED | — | — | — | — |
| MC-25-04 | OAuth Token Encryption. [§](ENGINEERING-MISSION.md#L806) | Required | IN PROGRESS | [OAuth adapters](../../app/MailCenter/Providers) and [account controller](../../app/Http/Controllers/MailCenter/AccountController.php) | [MailCenterOAuthTest](../../tests/Feature/MailCenterOAuthTest.php) | Google and Microsoft account-link tests passed with mocked HTTP | Live provider verification and mailbox operations pending |
| MC-25-05 | Secure Secrets Management. [§](ENGINEERING-MISSION.md#L807) | Required | NOT STARTED | — | — | — | — |
| MC-25-06 | CSRF Protection. [§](ENGINEERING-MISSION.md#L808) | Required | NOT STARTED | — | — | — | — |
| MC-25-07 | XSS Protection. [§](ENGINEERING-MISSION.md#L809) | Required | NOT STARTED | — | — | — | — |
| MC-25-08 | SQL Injection Prevention. [§](ENGINEERING-MISSION.md#L810) | Required | NOT STARTED | — | — | — | — |
| MC-25-09 | SSRF Protection. [§](ENGINEERING-MISSION.md#L811) | Required | IN PROGRESS | [Transport validation](../../app/MailCenter/Transport) | [Account test](../../tests/Feature/MailCenterCustomAccountTest.php), [resolver tests](../../tests/Unit/MailEndpointResolverTest.php) and [TLS fixture](../../tests/Fixtures/mail-transport-integration.php) | Encrypted storage, DNS address rejection and isolated TLS logins verified | Custom-account send and synchronization, and live external provider verification pending. |
| MC-25-10 | Content Security Policy. [§](ENGINEERING-MISSION.md#L812) | Required | NOT STARTED | — | — | — | — |
| MC-25-11 | Secure Session Management. [§](ENGINEERING-MISSION.md#L813) | Required | NOT STARTED | — | — | — | — |
| MC-25-12 | Rate Limiting. [§](ENGINEERING-MISSION.md#L814) | Required | NOT STARTED | — | — | — | — |
| MC-25-13 | Input Validation. [§](ENGINEERING-MISSION.md#L815) | Required | IN PROGRESS | [Draft routes](../../routes/mail-center.php) and [controller](../../app/Http/Controllers/MailCenter/DraftController.php) | [MailCenterDraftTest](../../tests/Feature/MailCenterDraftTest.php) | Draft route, request and session tests passed | Expand across each Mail Center module |
| MC-25-14 | Output Encoding. [§](ENGINEERING-MISSION.md#L816) | Required | NOT STARTED | — | — | — | — |
| MC-25-15 | Attachment Security. [§](ENGINEERING-MISSION.md#L817) | Required | IN PROGRESS | [Attachment controller](../../app/Http/Controllers/MailCenter/AttachmentController.php) | [MailCenterAttachmentTest](../../tests/Feature/MailCenterAttachmentTest.php) and [MailCenterDeliveryTest](../../tests/Feature/MailCenterDeliveryTest.php) | Encryption, isolated download, blocked MIME and mocked outgoing attachments tested | Dedicated malware scanning, inbound and inline previews, general archive and large-file support pending. |
| MC-25-16 | Webhook Signature Verification. [§](ENGINEERING-MISSION.md#L818) | Required | NOT STARTED | — | — | — | — |
| MC-25-17 | Audit Logging. [§](ENGINEERING-MISSION.md#L819) | Required | NOT STARTED | — | — | — | — |
| MC-25-18 | Sensitive Data Redaction. [§](ENGINEERING-MISSION.md#L820) | Required | IN PROGRESS | [Draft routes](../../routes/mail-center.php) and [controller](../../app/Http/Controllers/MailCenter/DraftController.php) | [MailCenterDraftTest](../../tests/Feature/MailCenterDraftTest.php) | Draft route, request and session tests passed | Expand across each Mail Center module |
| MC-25-19 | Dependency Security Scanning. [§](ENGINEERING-MISSION.md#L821) | Required | NOT STARTED | — | — | — | — |
| MC-25-20 | Secure Error Handling. [§](ENGINEERING-MISSION.md#L822) | Required | NOT STARTED | — | — | — | — |
| MC-25-21 | نفذ ضوابط SSRF لحماية الخادم من إعدادات SMTP وIMAP غير المصرح بها، ومن الوصول غير المقصود إلى الشبكات الداخلية وخدمات metadata. [§](ENGINEERING-MISSION.md#L824) | Required | IN PROGRESS | [Endpoint resolver](../../app/MailCenter/Transport/MailEndpointResolver.php) | [Resolver tests](../../tests/Unit/MailEndpointResolverTest.php), [TLS fixture](../../tests/Fixtures/mail-transport-integration.php) | SMTP and IMAP pin a validated globally routable IP and retain TLS hostname verification. Unsafe answers and blocked address ranges have unit coverage. | External network and deployment validation remains pending. |
| MC-25-22 | تعامل مع محتوى HTML والروابط والمرفقات الواردة باعتبارها غير موثوقة. [§](ENGINEERING-MISSION.md#L826) | Required | IN PROGRESS | [Inbound attachment service](../../app/MailCenter/Mailbox/InboundAttachments.php), [draft attachment controller](../../app/Http/Controllers/MailCenter/AttachmentController.php) | [Inbox message tests](../../tests/Feature/MailCenterMessageTest.php), [attachment tests](../../tests/Feature/MailCenterAttachmentTest.php) | Owner-only OAuth and bounded IMAP attachment downloads verify actual type and size. Native TLS fixture verifies IMAP download. | IMAP messages outside the wire-size limit and live provider validation remain pending. |
| MC-25-23 | احظر تحميل الصور الخارجية تلقائيًا في الرسائل الواردة، مع توفير خيار واضح لتحميلها. [§](ENGINEERING-MISSION.md#L828) | Required | IN PROGRESS | [Message reader](../../app/MailCenter/Mailbox/MessageDetailReader.php) | [MailCenterMessageTest](../../tests/Feature/MailCenterMessageTest.php) and [browser test](../../tests/visual/mail-center-drafts.spec.ts) | Gmail and Graph available headers, fallback, and text rendering verified | Full original MIME and user-controlled HTML or remote image rendering pending. |
| MC-25-24 | استخدم عرضًا آمنًا لمحتوى البريد لمنع تنفيذ JavaScript أو الوصول إلى جلسة المالك. [§](ENGINEERING-MISSION.md#L830) | Required | IN PROGRESS | [MIME and HTML readers](../../app/MailCenter/Mailbox) | [Message tests](../../tests/Feature/MailCenterMessageTest.php), [MIME tests](../../tests/Unit/ImapMessageContentTest.php) | Bounded multipart parsing, preferred plain text and server-side HTML text extraction | Incoming attachment downloads and live provider checks remain pending. |
| MC-25-25 | لا تحفظ كلمات المرور ورموز الوصول بصورة نصية مكشوفة. [§](ENGINEERING-MISSION.md#L832) | Required | VERIFIED | [Encrypted account fields](../../app/Models/MailAccount.php) | [OAuth tests](../../tests/Feature/MailCenterOAuthTest.php), [Custom credentials test](../../tests/Feature/MailCenterCustomAccountTest.php) | Stored connection passwords and OAuth tokens use encrypted attributes. | — |
| MC-25-26 | لا تضع الأسرار داخل المستودع أو حزم التحديث أو سجلات الاختبارات. [§](ENGINEERING-MISSION.md#L834) | Required | NOT STARTED | — | — | — | — |

## 26. قاعدة البيانات

| Criterion ID | Requirement | Priority | Implementation Status | Source Code Reference | Test Reference | Verification Evidence | Known Limitations |
| --- | --- | --- | --- | --- | --- | --- | --- |
| MC-26-01 | صمم مخطط قاعدة بيانات متوافقًا مع بنية الموقع الحالية. [§](ENGINEERING-MISSION.md#L840) | Required | NOT STARTED | — | — | — | — |
| MC-26-02 | email_accounts [§](ENGINEERING-MISSION.md#L844) | Required | NOT STARTED | — | — | — | — |
| MC-26-03 | sender_identities [§](ENGINEERING-MISSION.md#L845) | Required | NOT STARTED | — | — | — | — |
| MC-26-04 | email_messages [§](ENGINEERING-MISSION.md#L846) | Required | NOT STARTED | — | — | — | — |
| MC-26-05 | email_threads [§](ENGINEERING-MISSION.md#L847) | Required | NOT STARTED | — | — | — | — |
| MC-26-06 | email_attachments [§](ENGINEERING-MISSION.md#L848) | Required | NOT STARTED | — | — | — | — |
| MC-26-07 | email_contacts [§](ENGINEERING-MISSION.md#L849) | Required | NOT STARTED | — | — | — | — |
| MC-26-08 | email_contact_groups [§](ENGINEERING-MISSION.md#L850) | Required | NOT STARTED | — | — | — | — |
| MC-26-09 | email_templates [§](ENGINEERING-MISSION.md#L851) | Required | NOT STARTED | — | — | — | — |
| MC-26-10 | email_drafts [§](ENGINEERING-MISSION.md#L852) | Required | NOT STARTED | — | — | — | — |
| MC-26-11 | email_schedules [§](ENGINEERING-MISSION.md#L853) | Required | NOT STARTED | — | — | — | — |
| MC-26-12 | email_delivery_jobs [§](ENGINEERING-MISSION.md#L854) | Required | NOT STARTED | — | — | — | — |
| MC-26-13 | email_delivery_events [§](ENGINEERING-MISSION.md#L855) | Required | NOT STARTED | — | — | — | — |
| MC-26-14 | email_provider_settings [§](ENGINEERING-MISSION.md#L856) | Required | NOT STARTED | — | — | — | — |
| MC-26-15 | email_sync_state [§](ENGINEERING-MISSION.md#L857) | Required | NOT STARTED | — | — | — | — |
| MC-26-16 | email_domain_verifications [§](ENGINEERING-MISSION.md#L858) | Required | NOT STARTED | — | — | — | — |
| MC-26-17 | email_audit_logs [§](ENGINEERING-MISSION.md#L859) | Required | NOT STARTED | — | — | — | — |
| MC-26-18 | email_security_events [§](ENGINEERING-MISSION.md#L860) | Required | NOT STARTED | — | — | — | — |
| MC-26-19 | email_suppression_lists [§](ENGINEERING-MISSION.md#L861) | Required | NOT STARTED | — | — | — | — |
| MC-26-20 | email_user_preferences [§](ENGINEERING-MISSION.md#L862) | Required | NOT STARTED | — | — | — | — |
| MC-26-21 | الأسماء قابلة للتعديل وفق معايير المشروع. [§](ENGINEERING-MISSION.md#L864) | Required | NOT STARTED | — | — | — | — |
| MC-26-22 | Database Indexes. [§](ENGINEERING-MISSION.md#L868) | Required | NOT STARTED | — | — | — | — |
| MC-26-23 | Database Constraints. [§](ENGINEERING-MISSION.md#L869) | Required | NOT STARTED | — | — | — | — |
| MC-26-24 | Safe Migrations. [§](ENGINEERING-MISSION.md#L870) | Required | IN PROGRESS | [Database design](DATABASE.md) | [MailCenterSchemaTest](../../tests/Feature/MailCenterSchemaTest.php) and [artifact check](../../scripts/test-update-artifact.php) | Local code upgrade and rollback passed against 1.0.814 and 1.0.808 with isolated SQLite fixtures | Full Mail Center schema and final package pending |
| MC-26-25 | Transactional Operations عند الإمكان. [§](ENGINEERING-MISSION.md#L871) | Required | NOT STARTED | — | — | — | — |
| MC-26-26 | Data Integrity. [§](ENGINEERING-MISSION.md#L872) | Required | NOT STARTED | — | — | — | — |
| MC-26-27 | Data Isolation. [§](ENGINEERING-MISSION.md#L873) | Required | NOT STARTED | — | — | — | — |
| MC-26-28 | Retention Policies. [§](ENGINEERING-MISSION.md#L874) | Required | NOT STARTED | — | — | — | — |
| MC-26-29 | Migration Verification. [§](ENGINEERING-MISSION.md#L875) | Required | IN PROGRESS | [Database design](DATABASE.md) | [MailCenterSchemaTest](../../tests/Feature/MailCenterSchemaTest.php) and [artifact check](../../scripts/test-update-artifact.php) | Local code upgrade and rollback passed against 1.0.814 and 1.0.808 with isolated SQLite fixtures | Full Mail Center schema and final package pending |
| MC-26-30 | Rollback Procedures. [§](ENGINEERING-MISSION.md#L876) | Required | NOT STARTED | — | — | — | — |
| MC-26-31 | لا تغير أو تحذف البيانات الحالية دون ضرورة هندسية. [§](ENGINEERING-MISSION.md#L878) | Required | NOT STARTED | — | — | — | — |

## 27. النسخ الاحتياطي والخصوصية

| Criterion ID | Requirement | Priority | Implementation Status | Source Code Reference | Test Reference | Verification Evidence | Known Limitations |
| --- | --- | --- | --- | --- | --- | --- | --- |
| MC-27-01 | Encrypted Backups. [§](ENGINEERING-MISSION.md#L886) | Required | NOT STARTED | — | — | — | — |
| MC-27-02 | Data Export. [§](ENGINEERING-MISSION.md#L887) | Required | IN PROGRESS | [Owner export](../../app/MailCenter/Portability/OwnerMailExport.php) | [Export test](../../tests/Feature/MailCenterDataExportTest.php) | Password-confirmed streaming export includes owner drafts and attachments, account metadata, signatures, contacts, templates and cached inbox summaries. | Backup snapshot and complete portability round trip remain open. |
| MC-27-03 | Configurable Retention Policies. [§](ENGINEERING-MISSION.md#L888) | Required | NOT STARTED | — | — | — | — |
| MC-27-04 | Secure Account Disconnect. [§](ENGINEERING-MISSION.md#L889) | Required | IN PROGRESS | [Disconnect](../../app/Http/Controllers/MailCenter/AccountSettingsController.php) and [Google revocation](../../app/MailCenter/Providers/AccountRevoker.php) | [Disconnect tests](../../tests/Feature/MailCenterDisconnectTest.php) | Ownership, confirmation, safe local removal and mocked Google revoke tested | Live Google revoke and provider-side Microsoft consent removal still need verification. |
| MC-27-05 | OAuth Token Revocation. [§](ENGINEERING-MISSION.md#L890) | Required | IN PROGRESS | [Disconnect](../../app/Http/Controllers/MailCenter/AccountSettingsController.php) and [Google revocation](../../app/MailCenter/Providers/AccountRevoker.php) | [Disconnect tests](../../tests/Feature/MailCenterDisconnectTest.php) | Ownership, confirmation, safe local removal and mocked Google revoke tested | Live Google revoke and provider-side Microsoft consent removal still need verification. |
| MC-27-06 | Message Deletion. [§](ENGINEERING-MISSION.md#L891) | Required | NOT STARTED | — | — | — | — |
| MC-27-07 | Attachment Cleanup. [§](ENGINEERING-MISSION.md#L892) | Required | NOT STARTED | — | — | — | — |
| MC-27-08 | Disaster Recovery Documentation. [§](ENGINEERING-MISSION.md#L893) | Required | IN PROGRESS | [Data recovery rehearsal](ROLLBACK.md) | [Update artifact test](../../scripts/test-update-artifact.php) | Documented key custody, isolation, recovery checks and post-restore queue reconciliation. | Full disaster-recovery rehearsal with an encrypted backup remains open. |
| MC-27-09 | قلل تخزين البيانات الحساسة إلى الحد الضروري. [§](ENGINEERING-MISSION.md#L895) | Required | NOT STARTED | — | — | — | — |
| MC-27-10 | حافظ على خصوصية المراسلات. [§](ENGINEERING-MISSION.md#L897) | Required | NOT STARTED | — | — | — | — |
| MC-27-11 | لا تجمع بيانات تتبع غير لازمة. [§](ENGINEERING-MISSION.md#L899) | Required | NOT STARTED | — | — | — | — |

## 28. حماية موقع NEXVARY الحالي

| Criterion ID | Requirement | Priority | Implementation Status | Source Code Reference | Test Reference | Verification Evidence | Known Limitations |
| --- | --- | --- | --- | --- | --- | --- | --- |
| MC-28-01 | تعطيل الموقع. [§](ENGINEERING-MISSION.md#L907) | Required | NOT STARTED | — | — | — | — |
| MC-28-02 | إضعاف منظومة تسجيل الدخول. [§](ENGINEERING-MISSION.md#L908) | Required | NOT STARTED | — | — | — | — |
| MC-28-03 | تغيير بيانات دخول المالك. [§](ENGINEERING-MISSION.md#L909) | Required | NOT STARTED | — | — | — | — |
| MC-28-04 | المساس بصلاحيات المالك. [§](ENGINEERING-MISSION.md#L910) | Required | NOT STARTED | — | — | — | — |
| MC-28-05 | حذف وظائف قائمة. [§](ENGINEERING-MISSION.md#L911) | Required | NOT STARTED | — | — | — | — |
| MC-28-06 | حذف محتوى الموقع. [§](ENGINEERING-MISSION.md#L912) | Required | NOT STARTED | — | — | — | — |
| MC-28-07 | حذف المشاريع المنشورة. [§](ENGINEERING-MISSION.md#L913) | Required | NOT STARTED | — | — | — | — |
| MC-28-08 | حذف الملفات والصور. [§](ENGINEERING-MISSION.md#L914) | Required | NOT STARTED | — | — | — | — |
| MC-28-09 | إتلاف قواعد البيانات. [§](ENGINEERING-MISSION.md#L915) | Required | NOT STARTED | — | — | — | — |
| MC-28-10 | تغيير إعدادات الإنتاج دون تصريح. [§](ENGINEERING-MISSION.md#L916) | Required | NOT STARTED | — | — | — | — |
| MC-28-11 | نشر أسرار الشركة. [§](ENGINEERING-MISSION.md#L917) | Required | NOT STARTED | — | — | — | — |
| MC-28-12 | تغيير خصوصية المستودع. [§](ENGINEERING-MISSION.md#L918) | Required | NOT STARTED | — | — | — | — |
| MC-28-13 | تفعيل خدمات مدفوعة دون موافقة. [§](ENGINEERING-MISSION.md#L919) | Required | NOT STARTED | — | — | — | — |
| MC-28-14 | إرسال رسائل خارجية حقيقية غير مصرح بها. [§](ENGINEERING-MISSION.md#L920) | Required | NOT STARTED | — | — | — | — |
| MC-28-15 | تثبيت التحديث على خادم الإنتاج تلقائيًا. [§](ENGINEERING-MISSION.md#L921) | Required | NOT STARTED | — | — | — | — |
| MC-28-16 | يجب الحفاظ على جميع وظائف المنصة الحالية. [§](ENGINEERING-MISSION.md#L923) | Required | NOT STARTED | — | — | — | — |

## 29. الاختبارات الهندسية الإلزامية

| Criterion ID | Requirement | Priority | Implementation Status | Source Code Reference | Test Reference | Verification Evidence | Known Limitations |
| --- | --- | --- | --- | --- | --- | --- | --- |
| MC-29-01 | Unit Tests. [§](ENGINEERING-MISSION.md#L931) | Required | NOT STARTED | — | — | — | — |
| MC-29-02 | Integration Tests. [§](ENGINEERING-MISSION.md#L932) | Required | NOT STARTED | — | — | — | — |
| MC-29-03 | End-to-End Tests. [§](ENGINEERING-MISSION.md#L933) | Required | NOT STARTED | — | — | — | — |
| MC-29-04 | Authentication Tests. [§](ENGINEERING-MISSION.md#L934) | Required | NOT STARTED | — | — | — | — |
| MC-29-05 | Authorization Tests. [§](ENGINEERING-MISSION.md#L935) | Required | NOT STARTED | — | — | — | — |
| MC-29-06 | OAuth Tests. [§](ENGINEERING-MISSION.md#L936) | Required | IN PROGRESS | [OAuth adapters](../../app/MailCenter/Providers) and [account controller](../../app/Http/Controllers/MailCenter/AccountController.php) | [MailCenterOAuthTest](../../tests/Feature/MailCenterOAuthTest.php) | Google and Microsoft account-link tests passed with mocked HTTP | Live provider verification and mailbox operations pending |
| MC-29-07 | SMTP Tests. [§](ENGINEERING-MISSION.md#L937) | Required | IN PROGRESS | [SMTP dispatcher](../../app/MailCenter/Delivery/ProviderSender.php), [TLS transport](../../app/MailCenter/Transport/SmtpSessionFactory.php) | [Account test](../../tests/Feature/MailCenterCustomAccountTest.php), [TLS fixture](../../tests/Fixtures/mail-transport-integration.php) | Owner DNS proof, SMTP TLS acceptance, Bcc privacy and MIME tested | External provider delivery remains pending. |
| MC-29-08 | IMAP Tests. [§](ENGINEERING-MISSION.md#L938) | Required | IN PROGRESS | [IMAP reader](../../app/MailCenter/Mailbox/ImapMailboxReader.php) | [TLS fixture](../../tests/Fixtures/mail-transport-integration.php) | Native TLS EXAMINE, durable incremental UID batches and bounded single-part and multipart body parsing tested | External IMAP mailbox, other folders, existing-message read-state reconciliation, large IMAP attachments and multipart subtype coverage beyond mixed, alternative and related remain pending. |
| MC-29-09 | Provider API Tests. [§](ENGINEERING-MISSION.md#L939) | Required | IN PROGRESS | [Inbox imports and account access](../../app/MailCenter/Mailbox) | [MailCenterInboxTest](../../tests/Feature/MailCenterInboxTest.php) | Mocked Gmail and Graph import, read state, deduplication and refresh passed | Recent summaries only. Full bodies, incremental sync, folders and live tests pending. |
| MC-29-10 | Message Composition Tests. [§](ENGINEERING-MISSION.md#L940) | Required | NOT STARTED | — | — | — | — |
| MC-29-11 | Attachment Tests. [§](ENGINEERING-MISSION.md#L941) | Required | IN PROGRESS | [Attachment controller](../../app/Http/Controllers/MailCenter/AttachmentController.php) | [MailCenterAttachmentTest](../../tests/Feature/MailCenterAttachmentTest.php) and [MailCenterDeliveryTest](../../tests/Feature/MailCenterDeliveryTest.php) | Encryption, isolated download, blocked MIME and mocked outgoing attachments tested | Dedicated malware scanning, inbound and inline previews, general archive and large-file support pending. |
| MC-29-12 | Scheduling Tests. [§](ENGINEERING-MISSION.md#L942) | Required | IN PROGRESS | [Delivery service](../../app/MailCenter/Delivery) and [outbox setup](DEPLOYMENT.md) | [MailCenterDeliveryTest](../../tests/Feature/MailCenterDeliveryTest.php) | Owner-confirmed schedule, cancel, independent MIME and retry verified with mock providers | Live delivery, provider quotas, inbound bounces and further providers pending. |
| MC-29-13 | Retry Tests. [§](ENGINEERING-MISSION.md#L943) | Required | IN PROGRESS | [Delivery service](../../app/MailCenter/Delivery) and [outbox setup](DEPLOYMENT.md) | [MailCenterDeliveryTest](../../tests/Feature/MailCenterDeliveryTest.php) | Owner-confirmed schedule, cancel, independent MIME and retry verified with mock providers | Live delivery, provider quotas, inbound bounces and further providers pending. |
| MC-29-14 | Duplicate Prevention Tests. [§](ENGINEERING-MISSION.md#L944) | Required | IN PROGRESS | [Delivery service](../../app/MailCenter/Delivery) and [outbox setup](DEPLOYMENT.md) | [MailCenterDeliveryTest](../../tests/Feature/MailCenterDeliveryTest.php) | Owner-confirmed schedule, cancel, independent MIME and retry verified with mock providers | Live delivery, provider quotas, inbound bounces and further providers pending. |
| MC-29-15 | Sender Identity Tests. [§](ENGINEERING-MISSION.md#L945) | Required | IN PROGRESS | [Identity and privacy controls](PRIVACY.md) | [MailCenterIdentityTest](../../tests/Feature/MailCenterIdentityTest.php) | Owner-linked address restrictions and privacy preview tested | Plain-text drafts and connected mailbox addresses only. Provider aliases, delivery and actual headers pending. |
| MC-29-16 | Privacy Preview Tests. [§](ENGINEERING-MISSION.md#L946) | Required | IN PROGRESS | [Privacy preview and confirmation](../../app/Http/Controllers/MailCenter/PrivacyController.php) | [Delivery tests](../../tests/Feature/MailCenterDeliveryTest.php), [browser tests](../../tests/visual/mail-center-drafts.spec.ts) | Changed draft, identity or attachments require a fresh confirmation | Live external provider and richer content validation pending. |
| MC-29-17 | Raw Email Header Tests. [§](ENGINEERING-MISSION.md#L947) | Required | IN PROGRESS | [Message reader](../../app/MailCenter/Mailbox/MessageDetailReader.php) | [MailCenterMessageTest](../../tests/Feature/MailCenterMessageTest.php) and [browser test](../../tests/visual/mail-center-drafts.spec.ts) | Gmail and Graph available headers, fallback, and text rendering verified | Full original MIME and user-controlled HTML or remote image rendering pending. |
| MC-29-18 | Security Tests. [§](ENGINEERING-MISSION.md#L948) | Required | NOT STARTED | — | — | — | — |
| MC-29-19 | Accessibility Tests. [§](ENGINEERING-MISSION.md#L949) | Required | NOT STARTED | — | — | — | — |
| MC-29-20 | Responsive UI Tests. [§](ENGINEERING-MISSION.md#L950) | Required | NOT STARTED | — | — | — | — |
| MC-29-21 | RTL Tests. [§](ENGINEERING-MISSION.md#L951) | Required | NOT STARTED | — | — | — | — |
| MC-29-22 | Dark Mode Tests. [§](ENGINEERING-MISSION.md#L952) | Required | IN PROGRESS | [Design system](UI-DESIGN-SYSTEM.md) and [assets](ASSET-LICENSES.md) | [Chromium and axe](../../tests/visual/mail-center-drafts.spec.ts) | Arabic composer is checked in both themes and the chosen theme persists | Broader workflow and official provider branding remain pending. |
| MC-29-23 | Database Migration Tests. [§](ENGINEERING-MISSION.md#L953) | Required | IN PROGRESS | [Database design](DATABASE.md) | [MailCenterSchemaTest](../../tests/Feature/MailCenterSchemaTest.php) and [artifact check](../../scripts/test-update-artifact.php), [Candidate qualification](UPDATE-CHANNEL.md#v1-core-internal-candidate-qualification) | The candidate file update preserved the database before explicit activation. The owner activation applied the additive Mail Center schema in isolated SQLite copies of v1.0.814 and v1.0.808. | Recorded on an unpublished candidate in isolated test copies. Owner-approved release and hosting validation are separate. |
| MC-29-24 | Regression Tests. [§](ENGINEERING-MISSION.md#L954) | Required | NOT STARTED | — | — | — | — |
| MC-29-25 | Update Package Tests. [§](ENGINEERING-MISSION.md#L955) | Required | IN PROGRESS | [Database design](DATABASE.md) | [MailCenterSchemaTest](../../tests/Feature/MailCenterSchemaTest.php) and [artifact check](../../scripts/test-update-artifact.php), [Candidate qualification](UPDATE-CHANNEL.md#v1-core-internal-candidate-qualification) | The internal candidate passed the production dependency check, the cPanel file validator, the official-format archive manifest checks and SHA-256 verification of the archive and 8,515 payload entries. | Recorded on an unpublished candidate in isolated test copies. Owner-approved release and hosting validation are separate. |
| MC-29-26 | Upgrade Compatibility Tests. [§](ENGINEERING-MISSION.md#L956) | Required | IN PROGRESS | [Database design](DATABASE.md) | [MailCenterSchemaTest](../../tests/Feature/MailCenterSchemaTest.php) and [artifact check](../../scripts/test-update-artifact.php), [Candidate qualification](UPDATE-CHANNEL.md#v1-core-internal-candidate-qualification) | The internal candidate installed from both verified official baselines on isolated split-root copies. Existing bilingual routes, robots rules and sitemap passed smoke checks. | Recorded on an unpublished candidate in isolated test copies. Owner-approved release and hosting validation are separate. |
| MC-29-27 | Rollback Tests. [§](ENGINEERING-MISSION.md#L957) | Required | IN PROGRESS | [Database design](DATABASE.md) | [MailCenterSchemaTest](../../tests/Feature/MailCenterSchemaTest.php) and [artifact check](../../scripts/test-update-artifact.php), [Candidate qualification](UPDATE-CHANNEL.md#v1-core-internal-candidate-qualification) | Rollback restored the prior release marker for both tested official baselines and retained the explicitly activated Mail Center tables and protected inputs. | Recorded on an unpublished candidate in isolated test copies. Owner-approved release and hosting validation are separate. |
| MC-29-28 | اختبر جميع الأزرار والروابط والقوائم والوظائف الفعلية. [§](ENGINEERING-MISSION.md#L959) | Required | NOT STARTED | — | — | — | — |
| MC-29-29 | استخدم Mock Providers وSandbox وحسابات اختبار مصرح بها عند الحاجة. [§](ENGINEERING-MISSION.md#L961) | Required | NOT STARTED | — | — | — | — |
| MC-29-30 | ميز بين الاختبارات المحاكية والتكاملات التي تم اختبارها فعليًا مع الخدمات الخارجية. [§](ENGINEERING-MISSION.md#L963) | Required | NOT STARTED | — | — | — | — |
| MC-29-31 | لا تعتبر نجاح Mock Test دليلًا على نجاح الاتصال الحقيقي بمزود البريد. [§](ENGINEERING-MISSION.md#L965) | Required | NOT STARTED | — | — | — | — |

## 30. مصفوفة القبول الهندسي

| Criterion ID | Requirement | Priority | Implementation Status | Source Code Reference | Test Reference | Verification Evidence | Known Limitations |
| --- | --- | --- | --- | --- | --- | --- | --- |
| MC-30-01 | docs/mail-center/ACCEPTANCE-MATRIX.md [§](ENGINEERING-MISSION.md#L973) | Required | NOT STARTED | — | — | — | — |
| MC-30-02 | يجب أن يتضمن جميع المتطلبات الوظيفية والأمنية والتصميمية ومتطلبات النشر. [§](ENGINEERING-MISSION.md#L975) | Required | NOT STARTED | — | — | — | — |
| MC-30-03 | Criterion ID. [§](ENGINEERING-MISSION.md#L979) | Required | NOT STARTED | — | — | — | — |
| MC-30-04 | Requirement. [§](ENGINEERING-MISSION.md#L980) | Required | NOT STARTED | — | — | — | — |
| MC-30-05 | Priority. [§](ENGINEERING-MISSION.md#L981) | Required | NOT STARTED | — | — | — | — |
| MC-30-06 | Implementation Status. [§](ENGINEERING-MISSION.md#L982) | Required | NOT STARTED | — | — | — | — |
| MC-30-07 | Source Code Reference. [§](ENGINEERING-MISSION.md#L983) | Required | NOT STARTED | — | — | — | — |
| MC-30-08 | Test Reference. [§](ENGINEERING-MISSION.md#L984) | Required | NOT STARTED | — | — | — | — |
| MC-30-09 | Verification Evidence. [§](ENGINEERING-MISSION.md#L985) | Required | NOT STARTED | — | — | — | — |
| MC-30-10 | Known Limitations. [§](ENGINEERING-MISSION.md#L986) | Required | NOT STARTED | — | — | — | — |
| MC-30-11 | NOT STARTED. [§](ENGINEERING-MISSION.md#L990) | Required | NOT STARTED | — | — | — | — |
| MC-30-12 | IN PROGRESS. [§](ENGINEERING-MISSION.md#L991) | Required | NOT STARTED | — | — | — | — |
| MC-30-13 | IMPLEMENTED. [§](ENGINEERING-MISSION.md#L992) | Required | NOT STARTED | — | — | — | — |
| MC-30-14 | VERIFIED. [§](ENGINEERING-MISSION.md#L993) | Required | NOT STARTED | — | — | — | — |
| MC-30-15 | BLOCKED. [§](ENGINEERING-MISSION.md#L994) | Required | NOT STARTED | — | — | — | — |
| MC-30-16 | FAILED. [§](ENGINEERING-MISSION.md#L995) | Required | NOT STARTED | — | — | — | — |
| MC-30-17 | لا تعتبر كتابة الكود وحدها إثباتًا لاكتمال المتطلب. [§](ENGINEERING-MISSION.md#L997) | Required | NOT STARTED | — | — | — | — |
| MC-30-18 | لا تخترع نتائج اختبارات أو نسب إنجاز غير مدعومة بالأدلة. [§](ENGINEERING-MISSION.md#L999) | Required | NOT STARTED | — | — | — | — |

## 31. الوثائق الهندسية

| Criterion ID | Requirement | Priority | Implementation Status | Source Code Reference | Test Reference | Verification Evidence | Known Limitations |
| --- | --- | --- | --- | --- | --- | --- | --- |
| MC-31-01 | AGENTS.md [§](ENGINEERING-MISSION.md#L1007) | Required | NOT STARTED | — | — | — | — |
| MC-31-02 | docs/mail-center/ENGINEERING-CHARTER.md [§](ENGINEERING-MISSION.md#L1008) | Required | NOT STARTED | — | — | — | — |
| MC-31-03 | docs/mail-center/ARCHITECTURE.md [§](ENGINEERING-MISSION.md#L1009) | Required | NOT STARTED | — | — | — | — |
| MC-31-04 | docs/mail-center/SECURITY.md [§](ENGINEERING-MISSION.md#L1010) | Required | NOT STARTED | — | — | — | — |
| MC-31-05 | docs/mail-center/THREAT-MODEL.md [§](ENGINEERING-MISSION.md#L1011) | Required | NOT STARTED | — | — | — | — |
| MC-31-06 | docs/mail-center/API.md [§](ENGINEERING-MISSION.md#L1012) | Required | NOT STARTED | — | — | — | — |
| MC-31-07 | docs/mail-center/DATABASE.md [§](ENGINEERING-MISSION.md#L1013) | Required | NOT STARTED | — | — | — | — |
| MC-31-08 | docs/mail-center/PROVIDER-SETUP.md [§](ENGINEERING-MISSION.md#L1014) | Required | NOT STARTED | — | — | — | — |
| MC-31-09 | docs/mail-center/PRIVACY.md [§](ENGINEERING-MISSION.md#L1015) | Required | NOT STARTED | — | — | — | — |
| MC-31-10 | docs/mail-center/UI-DESIGN-SYSTEM.md [§](ENGINEERING-MISSION.md#L1016) | Required | NOT STARTED | — | — | — | — |
| MC-31-11 | docs/mail-center/ASSET-LICENSES.md [§](ENGINEERING-MISSION.md#L1017) | Required | NOT STARTED | — | — | — | — |
| MC-31-12 | docs/mail-center/ACCEPTANCE-MATRIX.md [§](ENGINEERING-MISSION.md#L1018) | Required | NOT STARTED | — | — | — | — |
| MC-31-13 | docs/mail-center/TESTING.md [§](ENGINEERING-MISSION.md#L1019) | Required | NOT STARTED | — | — | — | — |
| MC-31-14 | docs/mail-center/DEPLOYMENT.md [§](ENGINEERING-MISSION.md#L1020) | Required | NOT STARTED | — | — | — | — |
| MC-31-15 | docs/mail-center/UPDATE-CHANNEL.md [§](ENGINEERING-MISSION.md#L1021) | Required | NOT STARTED | — | — | — | — |
| MC-31-16 | docs/mail-center/ROLLBACK.md [§](ENGINEERING-MISSION.md#L1022) | Required | NOT STARTED | — | — | — | — |
| MC-31-17 | docs/mail-center/RELEASE-NOTES.md [§](ENGINEERING-MISSION.md#L1023) | Required | NOT STARTED | — | — | — | — |
| MC-31-18 | لا تستبدل تعليمات AGENTS.md الحالية بصورة تؤثر على بقية المشروع. [§](ENGINEERING-MISSION.md#L1025) | Required | NOT STARTED | — | — | — | — |
| MC-31-19 | يجب أن يتمكن أي مهندس آخر من استكمال التطوير اعتمادًا على الوثائق والكود والاختبارات. [§](ENGINEERING-MISSION.md#L1027) | Required | NOT STARTED | — | — | — | — |

## 32. سياسة GitHub الإلزامية

| Criterion ID | Requirement | Priority | Implementation Status | Source Code Reference | Test Reference | Verification Evidence | Known Limitations |
| --- | --- | --- | --- | --- | --- | --- | --- |
| MC-32-01 | Mandatory GitHub Persistence Policy. [§](ENGINEERING-MISSION.md#L1033) | Required | NOT STARTED | — | — | — | — |
| MC-32-02 | شغل الاختبارات المرتبطة بها. [§](ENGINEERING-MISSION.md#L1037) | Required | NOT STARTED | — | — | — | — |
| MC-32-03 | أصلح الأخطاء المكتشفة. [§](ENGINEERING-MISSION.md#L1038) | Required | NOT STARTED | — | — | — | — |
| MC-32-04 | حدّث الوثائق. [§](ENGINEERING-MISSION.md#L1039) | Required | NOT STARTED | — | — | — | — |
| MC-32-05 | حدّث مصفوفة القبول. [§](ENGINEERING-MISSION.md#L1040) | Required | NOT STARTED | — | — | — | — |
| MC-32-06 | أنشئ Commit واضحًا. [§](ENGINEERING-MISSION.md#L1041) | Required | NOT STARTED | — | — | — | — |
| MC-32-07 | نفذ Push إلى GitHub. [§](ENGINEERING-MISSION.md#L1042) | Required | NOT STARTED | — | — | — | — |
| MC-32-08 | تحقق من Remote Commit SHA. [§](ENGINEERING-MISSION.md#L1043) | Required | NOT STARTED | — | — | — | — |
| MC-32-09 | راجع GitHub Actions. [§](ENGINEERING-MISSION.md#L1044) | Required | NOT STARTED | — | — | — | — |
| MC-32-10 | انتقل إلى المرحلة التالية. [§](ENGINEERING-MISSION.md#L1045) | Required | NOT STARTED | — | — | — | — |
| MC-32-11 | لا تنتظر اكتمال المشروع بالكامل قبل رفع التعديلات. [§](ENGINEERING-MISSION.md#L1047) | Required | NOT STARTED | — | — | — | — |
| MC-32-12 | لا تترك العمل المكتمل داخل بيئة Codex فقط. [§](ENGINEERING-MISSION.md#L1049) | Required | NOT STARTED | — | — | — | — |
| MC-32-13 | يجب أن يكون GitHub هو المصدر الرسمي للحقيقة. [§](ENGINEERING-MISSION.md#L1051) | Required | NOT STARTED | — | — | — | — |
| MC-32-14 | التزم بسياسات حماية الفروع والمراجعة الموجودة. [§](ENGINEERING-MISSION.md#L1053) | Required | NOT STARTED | — | — | — | — |
| MC-32-15 | لا تستخدم Force Push أو تتجاوز ضوابط حماية الفروع. [§](ENGINEERING-MISSION.md#L1055) | Required | NOT STARTED | — | — | — | — |

## 33. التكامل مع قناة التحديثات الحالية

| Criterion ID | Requirement | Priority | Implementation Status | Source Code Reference | Test Reference | Verification Evidence | Known Limitations |
| --- | --- | --- | --- | --- | --- | --- | --- |
| MC-33-01 | Mandatory Existing Update Channel Integration. [§](ENGINEERING-MISSION.md#L1061) | Required | NOT STARTED | — | — | — | — |
| MC-33-02 | هذا القسم متطلب أساسي وله الأولوية على أي تعليمات نشر متعارضة. [§](ENGINEERING-MISSION.md#L1063) | Required | NOT STARTED | — | — | — | — |
| MC-33-03 | يجب فحص واستخدام قناة التحديثات الموجودة حاليًا في موقع NEXVARY. [§](ENGINEERING-MISSION.md#L1065) | Required | NOT STARTED | — | — | — | — |
| MC-33-04 | نظام التحديثات الحالي. [§](ENGINEERING-MISSION.md#L1069) | Required | NOT STARTED | — | — | — | — |
| MC-33-05 | ملفات Update Manifest. [§](ENGINEERING-MISSION.md#L1070) | Required | NOT STARTED | — | — | — | — |
| MC-33-06 | طريقة ترقيم الإصدارات. [§](ENGINEERING-MISSION.md#L1071) | Required | NOT STARTED | — | — | — | — |
| MC-33-07 | GitHub Releases السابقة. [§](ENGINEERING-MISSION.md#L1072) | Required | NOT STARTED | — | — | — | — |
| MC-33-08 | Git Tags. [§](ENGINEERING-MISSION.md#L1073) | Required | NOT STARTED | — | — | — | — |
| MC-33-09 | حزم التحديث السابقة. [§](ENGINEERING-MISSION.md#L1074) | Required | NOT STARTED | — | — | — | — |
| MC-33-10 | GitHub Actions. [§](ENGINEERING-MISSION.md#L1075) | Required | NOT STARTED | — | — | — | — |
| MC-33-11 | آلية بناء الحزم. [§](ENGINEERING-MISSION.md#L1076) | Required | NOT STARTED | — | — | — | — |
| MC-33-12 | آلية تنزيل التحديثات. [§](ENGINEERING-MISSION.md#L1077) | Required | NOT STARTED | — | — | — | — |
| MC-33-13 | آلية التحقق من سلامة الحزم. [§](ENGINEERING-MISSION.md#L1078) | Required | NOT STARTED | — | — | — | — |
| MC-33-14 | آلية تثبيت التحديث. [§](ENGINEERING-MISSION.md#L1079) | Required | NOT STARTED | — | — | — | — |
| MC-33-15 | آلية التراجع Rollback. [§](ENGINEERING-MISSION.md#L1080) | Required | IN PROGRESS | [Existing update channel](UPDATE-CHANNEL.md) | [Package exercise](../../scripts/test-update-artifact.php), [Candidate qualification](UPDATE-CHANNEL.md#v1-core-internal-candidate-qualification) | The existing file rollback restored both supported prior release markers with retained activation data on isolated copies. | Recorded on an unpublished candidate in isolated test copies. Owner-approved release and hosting validation are separate. |
| MC-33-16 | توافق الإصدارات. [§](ENGINEERING-MISSION.md#L1081) | Required | NOT STARTED | — | — | — | — |
| MC-33-17 | لا تنشئ قناة تحديث جديدة. [§](ENGINEERING-MISSION.md#L1083) | Required | NOT STARTED | — | — | — | — |
| MC-33-18 | لا تستبدل قناة التحديث الحالية. [§](ENGINEERING-MISSION.md#L1085) | Required | NOT STARTED | — | — | — | — |
| MC-33-19 | لا تغير نظام التحديثات دون ضرورة هندسية وموافقة عند الحاجة. [§](ENGINEERING-MISSION.md#L1087) | Required | NOT STARTED | — | — | — | — |
| MC-33-20 | يجب أن يصل الإصدار الجديد إلى نفس قناة التحديثات التي يستخدمها مالك الموقع حاليًا. [§](ENGINEERING-MISSION.md#L1089) | Required | NOT STARTED | — | — | — | — |

## 34. إنشاء حزمة التحديث الإنتاجية

| Criterion ID | Requirement | Priority | Implementation Status | Source Code Reference | Test Reference | Verification Evidence | Known Limitations |
| --- | --- | --- | --- | --- | --- | --- | --- |
| MC-34-01 | حدد رقم الإصدار الجديد وفق النظام الحالي. [§](ENGINEERING-MISSION.md#L1097) | Required | NOT STARTED | — | — | — | — |
| MC-34-02 | أنشئ Release Notes. [§](ENGINEERING-MISSION.md#L1098) | Required | NOT STARTED | — | — | — | — |
| MC-34-03 | حدّث Changelog. [§](ENGINEERING-MISSION.md#L1099) | Required | NOT STARTED | — | — | — | — |
| MC-34-04 | أنشئ Git Tag عند الحاجة. [§](ENGINEERING-MISSION.md#L1100) | Required | NOT STARTED | — | — | — | — |
| MC-34-05 | ابنِ حزمة التحديث الرسمية. [§](ENGINEERING-MISSION.md#L1101) | Required | NOT STARTED | — | — | — | — |
| MC-34-06 | ضمّن ملفات الكود الجديدة والمعدلة. [§](ENGINEERING-MISSION.md#L1102) | Required | NOT STARTED | — | — | — | — |
| MC-34-07 | ضمّن ملفات الواجهات. [§](ENGINEERING-MISSION.md#L1103) | Required | NOT STARTED | — | — | — | — |
| MC-34-08 | ضمّن الأيقونات والشعارات المرخصة. [§](ENGINEERING-MISSION.md#L1104) | Required | NOT STARTED | — | — | — | — |
| MC-34-09 | ضمّن الترجمات. [§](ENGINEERING-MISSION.md#L1105) | Required | NOT STARTED | — | — | — | — |
| MC-34-10 | ضمّن الاعتماديات اللازمة. [§](ENGINEERING-MISSION.md#L1106) | Required | NOT STARTED | — | — | — | — |
| MC-34-11 | ضمّن Database Migrations. [§](ENGINEERING-MISSION.md#L1107) | Required | IN PROGRESS | [Database design](DATABASE.md) | [MailCenterSchemaTest](../../tests/Feature/MailCenterSchemaTest.php) and [artifact check](../../scripts/test-update-artifact.php) | Local code upgrade and rollback passed against 1.0.814 and 1.0.808 with isolated SQLite fixtures | Full Mail Center schema and final package pending |
| MC-34-12 | ضمّن ملفات الإعداد المطلوبة دون أسرار. [§](ENGINEERING-MISSION.md#L1108) | Required | NOT STARTED | — | — | — | — |
| MC-34-13 | تحقق من سلامة الحزمة. [§](ENGINEERING-MISSION.md#L1109) | Required | NOT STARTED | — | — | — | — |
| MC-34-14 | أنشئ Checksum وفق الآلية المعتمدة. [§](ENGINEERING-MISSION.md#L1110) | Required | NOT STARTED | — | — | — | — |
| MC-34-15 | استخدم التوقيع الرقمي المعتمد إن وجد. [§](ENGINEERING-MISSION.md#L1111) | Required | NOT STARTED | — | — | — | — |
| MC-34-16 | اربط الحزمة بالـ Commit SHA الصحيح. [§](ENGINEERING-MISSION.md#L1112) | Required | NOT STARTED | — | — | — | — |
| MC-34-17 | اختبر الحزمة على بيئة اختبار مماثلة للإنتاج. [§](ENGINEERING-MISSION.md#L1113) | Required | NOT STARTED | — | — | — | — |
| MC-34-18 | اختبر الترقية من الإصدار الحالي. [§](ENGINEERING-MISSION.md#L1114) | Required | NOT STARTED | — | — | — | — |
| MC-34-19 | اختبر Rollback. [§](ENGINEERING-MISSION.md#L1115) | Required | NOT STARTED | — | — | — | — |
| MC-34-20 | لا تنشر حزمة ناقصة أو غير مختبرة. [§](ENGINEERING-MISSION.md#L1117) | Required | NOT STARTED | — | — | — | — |
| MC-34-21 | لا تضع بيانات اعتماد أو مفاتيح API أو ملفات بيئة حساسة داخل الحزمة. [§](ENGINEERING-MISSION.md#L1119) | Required | NOT STARTED | — | — | — | — |

## 35. نشر الإصدار في قناة التحديثات الرسمية

| Criterion ID | Requirement | Priority | Implementation Status | Source Code Reference | Test Reference | Verification Evidence | Known Limitations |
| --- | --- | --- | --- | --- | --- | --- | --- |
| MC-35-01 | Mandatory Official Update Channel Publishing. [§](ENGINEERING-MISSION.md#L1125) | Required | NOT STARTED | — | — | — | — |
| MC-35-02 | تحقق من رفع الكود النهائي إلى GitHub. [§](ENGINEERING-MISSION.md#L1129) | Required | NOT STARTED | — | — | — | — |
| MC-35-03 | تحقق من Remote Commit SHA. [§](ENGINEERING-MISSION.md#L1130) | Required | NOT STARTED | — | — | — | — |
| MC-35-04 | تحقق من نجاح الاختبارات المطلوبة. [§](ENGINEERING-MISSION.md#L1131) | Required | NOT STARTED | — | — | — | — |
| MC-35-05 | أنشئ الإصدار الرسمي وفق آلية المشروع. [§](ENGINEERING-MISSION.md#L1132) | Required | NOT STARTED | — | — | — | — |
| MC-35-06 | ارفع حزمة التحديث. [§](ENGINEERING-MISSION.md#L1133) | Required | NOT STARTED | — | — | — | — |
| MC-35-07 | ارفع ملفات التحقق اللازمة. [§](ENGINEERING-MISSION.md#L1134) | Required | NOT STARTED | — | — | — | — |
| MC-35-08 | حدّث Update Manifest وفق بنيته الحالية. [§](ENGINEERING-MISSION.md#L1135) | Required | NOT STARTED | — | — | — | — |
| MC-35-09 | انشر Release Notes. [§](ENGINEERING-MISSION.md#L1136) | Required | NOT STARTED | — | — | — | — |
| MC-35-10 | انشر الإصدار في قناة التحديثات الرسمية. [§](ENGINEERING-MISSION.md#L1137) | Required | NOT STARTED | — | — | — | — |
| MC-35-11 | تحقق من إمكانية اكتشاف الإصدار عبر آلية التحديث الحالية. [§](ENGINEERING-MISSION.md#L1138) | Required | NOT STARTED | — | — | — | — |
| MC-35-12 | تحقق من إمكانية تنزيل الحزمة. [§](ENGINEERING-MISSION.md#L1139) | Required | NOT STARTED | — | — | — | — |
| MC-35-13 | تحقق من توافقها مع نظام التثبيت الحالي. [§](ENGINEERING-MISSION.md#L1140) | Required | NOT STARTED | — | — | — | — |
| MC-35-14 | إذا كانت قناة التحديث تستخدم GitHub Releases، فاستخدم GitHub Releases. [§](ENGINEERING-MISSION.md#L1142) | Required | NOT STARTED | — | — | — | — |
| MC-35-15 | إذا كانت تستخدم خادم تحديثات أو آلية أخرى، فاستخدم الآلية الموجودة. [§](ENGINEERING-MISSION.md#L1144) | Required | NOT STARTED | — | — | — | — |
| MC-35-16 | مجرد رفع التعديلات إلى GitHub لا يعتبر إتمامًا للمهمة. [§](ENGINEERING-MISSION.md#L1146) | Required | NOT STARTED | — | — | — | — |
| MC-35-17 | مجرد إنشاء Pull Request لا يعتبر إتمامًا للمهمة. [§](ENGINEERING-MISSION.md#L1148) | Required | NOT STARTED | — | — | — | — |
| MC-35-18 | مجرد إنشاء Release دون نشره في قناة التحديثات الفعلية لا يعتبر إتمامًا للمهمة. [§](ENGINEERING-MISSION.md#L1150) | Required | NOT STARTED | — | — | — | — |
| MC-35-19 | إذا تطلب النشر صلاحيات أو أسرارًا غير متاحة، وثق العائق بدقة ولا تتجاوزه بطرق غير مصرح بها. [§](ENGINEERING-MISSION.md#L1152) | Required | NOT STARTED | — | — | — | — |

## 36. التحكم الحصري للمالك في تثبيت التحديث

| Criterion ID | Requirement | Priority | Implementation Status | Source Code Reference | Test Reference | Verification Evidence | Known Limitations |
| --- | --- | --- | --- | --- | --- | --- | --- |
| MC-36-01 | Owner-Controlled Production Installation. [§](ENGINEERING-MISSION.md#L1158) | Required | NOT STARTED | — | — | — | — |
| MC-36-02 | المالك وحده يحتفظ بقرار تثبيت التحديث على الموقع الحي. [§](ENGINEERING-MISSION.md#L1160) | Required | NOT STARTED | — | — | — | — |
| MC-36-03 | https://nexvary.com/secure-control [§](ENGINEERING-MISSION.md#L1164) | Required | NOT STARTED | — | — | — | — |
| MC-36-04 | الإصدار الحالي. [§](ENGINEERING-MISSION.md#L1168) | Required | NOT STARTED | — | — | — | — |
| MC-36-05 | الإصدار الجديد. [§](ENGINEERING-MISSION.md#L1169) | Required | NOT STARTED | — | — | — | — |
| MC-36-06 | تاريخ الإصدار. [§](ENGINEERING-MISSION.md#L1170) | Required | NOT STARTED | — | — | — | — |
| MC-36-07 | وصف التحديث. [§](ENGINEERING-MISSION.md#L1171) | Required | NOT STARTED | — | — | — | — |
| MC-36-08 | سجل التغييرات. [§](ENGINEERING-MISSION.md#L1172) | Required | NOT STARTED | — | — | — | — |
| MC-36-09 | حالة التحقق من الحزمة. [§](ENGINEERING-MISSION.md#L1173) | Required | NOT STARTED | — | — | — | — |
| MC-36-10 | خيار تثبيت التحديث. [§](ENGINEERING-MISSION.md#L1174) | Required | NOT STARTED | — | — | — | — |
| MC-36-11 | يجب احترام إمكانيات النظام الحالي وعدم إنشاء واجهة تحديث موازية. [§](ENGINEERING-MISSION.md#L1176) | Required | NOT STARTED | — | — | — | — |
| MC-36-12 | تثبيت التحديث تلقائيًا. [§](ENGINEERING-MISSION.md#L1180) | Required | NOT STARTED | — | — | — | — |
| MC-36-13 | نشر الكود مباشرة على خادم الإنتاج. [§](ENGINEERING-MISSION.md#L1181) | Required | NOT STARTED | — | — | — | — |
| MC-36-14 | تجاوز قرار المالك. [§](ENGINEERING-MISSION.md#L1182) | Required | NOT STARTED | — | — | — | — |
| MC-36-15 | تشغيل Database Migrations على قاعدة بيانات الإنتاج قبل التثبيت المصرح به. [§](ENGINEERING-MISSION.md#L1183) | Required | NOT STARTED | — | — | — | — |
| MC-36-16 | تغيير بيانات دخول المالك. [§](ENGINEERING-MISSION.md#L1184) | Required | NOT STARTED | — | — | — | — |
| MC-36-17 | تعطيل النسخة الحالية من الموقع. [§](ENGINEERING-MISSION.md#L1185) | Required | NOT STARTED | — | — | — | — |
| MC-36-18 | إذا كانت آلية نشر الإصدار تؤدي تلقائيًا إلى تحديث الإنتاج، يجب استخدام المسار المعتمد الذي يفصل نشر الحزمة عن تثبيتها. إذا تعذر ذلك، أوقف عملية النشر المؤثرة على الإنتاج ووثق العائق. [§](ENGINEERING-MISSION.md#L1187) | Required | NOT STARTED | — | — | — | — |
| MC-36-19 | المطلوب هو جعل التحديث جاهزًا للتثبيت اليدوي بواسطة المالك، وليس تثبيته نيابة عنه. [§](ENGINEERING-MISSION.md#L1189) | Required | NOT STARTED | — | — | — | — |

## 37. التوافق مع الإصدارات السابقة

| Criterion ID | Requirement | Priority | Implementation Status | Source Code Reference | Test Reference | Verification Evidence | Known Limitations |
| --- | --- | --- | --- | --- | --- | --- | --- |
| MC-37-01 | Backward Compatibility Requirements. [§](ENGINEERING-MISSION.md#L1195) | Required | NOT STARTED | — | — | — | — |
| MC-37-02 | حساب المالك. [§](ENGINEERING-MISSION.md#L1199) | Required | NOT STARTED | — | — | — | — |
| MC-37-03 | حسابات المستخدمين. [§](ENGINEERING-MISSION.md#L1200) | Required | NOT STARTED | — | — | — | — |
| MC-37-04 | صلاحيات المستخدمين. [§](ENGINEERING-MISSION.md#L1201) | Required | NOT STARTED | — | — | — | — |
| MC-37-05 | المحتوى المنشور. [§](ENGINEERING-MISSION.md#L1202) | Required | NOT STARTED | — | — | — | — |
| MC-37-06 | المشاريع. [§](ENGINEERING-MISSION.md#L1203) | Required | NOT STARTED | — | — | — | — |
| MC-37-07 | الصور. [§](ENGINEERING-MISSION.md#L1204) | Required | NOT STARTED | — | — | — | — |
| MC-37-08 | الملفات. [§](ENGINEERING-MISSION.md#L1205) | Required | NOT STARTED | — | — | — | — |
| MC-37-09 | إعدادات الموقع. [§](ENGINEERING-MISSION.md#L1206) | Required | NOT STARTED | — | — | — | — |
| MC-37-10 | قواعد البيانات. [§](ENGINEERING-MISSION.md#L1207) | Required | NOT STARTED | — | — | — | — |
| MC-37-11 | التراخيص. [§](ENGINEERING-MISSION.md#L1208) | Required | NOT STARTED | — | — | — | — |
| MC-37-12 | إعدادات الأمان. [§](ENGINEERING-MISSION.md#L1209) | Required | NOT STARTED | — | — | — | — |
| MC-37-13 | نظام التحديثات. [§](ENGINEERING-MISSION.md#L1210) | Required | NOT STARTED | — | — | — | — |
| MC-37-14 | جميع الوظائف الموجودة. [§](ENGINEERING-MISSION.md#L1211) | Required | NOT STARTED | — | — | — | — |
| MC-37-15 | يجب ألا يؤدي تثبيت NEXVARY Mail Center إلى فقدان البيانات أو إعادة تهيئة الموقع. [§](ENGINEERING-MISSION.md#L1213) | Required | NOT STARTED | — | — | — | — |
| MC-37-16 | اختبر الترقية من الإصدار السابق باستخدام بيانات اختبار مماثلة لبنية الإنتاج. [§](ENGINEERING-MISSION.md#L1215) | Required | NOT STARTED | — | — | — | — |
| MC-37-17 | وثق طريقة التراجع في حالة فشل التثبيت. [§](ENGINEERING-MISSION.md#L1217) | Required | NOT STARTED | — | — | — | — |

## 38. مراحل التنفيذ

| Criterion ID | Requirement | Priority | Implementation Status | Source Code Reference | Test Reference | Verification Evidence | Known Limitations |
| --- | --- | --- | --- | --- | --- | --- | --- |
| MC-38-01 | Phase 01 — Repository Audit. [§](ENGINEERING-MISSION.md#L1225) | Required | VERIFIED | [Baseline review](ARCHITECTURE.md#verified-baseline) | — | Repository and release configuration inspected | Review runtime details before publication |
| MC-38-02 | Phase 02 — Engineering Architecture. [§](ENGINEERING-MISSION.md#L1227) | Required | IN PROGRESS | [Architecture](ARCHITECTURE.md) and [Draft editor](../../resources/js/pages/admin/mail-center/drafts.tsx) | [MailCenterDraftTest](../../tests/Feature/MailCenterDraftTest.php) | Owner draft workspace foundation | Full phase criteria pending |
| MC-38-03 | Phase 03 — Database & Infrastructure. [§](ENGINEERING-MISSION.md#L1229) | Required | IN PROGRESS | [Database design](DATABASE.md) | [MailCenterSchemaTest](../../tests/Feature/MailCenterSchemaTest.php) and [artifact check](../../scripts/test-update-artifact.php) | Local code upgrade and rollback passed against 1.0.814 and 1.0.808 with isolated SQLite fixtures | Full Mail Center schema and final package pending |
| MC-38-04 | Phase 04 — Provider Abstraction. [§](ENGINEERING-MISSION.md#L1231) | Required | IN PROGRESS | [OAuth adapters](../../app/MailCenter/Providers) and [account controller](../../app/Http/Controllers/MailCenter/AccountController.php) | [MailCenterOAuthTest](../../tests/Feature/MailCenterOAuthTest.php) | Google and Microsoft account-link tests passed with mocked HTTP | Live provider verification and mailbox operations pending |
| MC-38-05 | Phase 05 — Gmail Integration. [§](ENGINEERING-MISSION.md#L1233) | Required | IN PROGRESS | [OAuth adapters](../../app/MailCenter/Providers) and [account controller](../../app/Http/Controllers/MailCenter/AccountController.php) | [MailCenterOAuthTest](../../tests/Feature/MailCenterOAuthTest.php) | Google and Microsoft account-link tests passed with mocked HTTP | Live provider verification and mailbox operations pending |
| MC-38-06 | Phase 06 — Microsoft Integration. [§](ENGINEERING-MISSION.md#L1235) | Required | IN PROGRESS | [OAuth adapters](../../app/MailCenter/Providers) and [account controller](../../app/Http/Controllers/MailCenter/AccountController.php) | [MailCenterOAuthTest](../../tests/Feature/MailCenterOAuthTest.php) | Google and Microsoft account-link tests passed with mocked HTTP | Live provider verification and mailbox operations pending |
| MC-38-07 | Phase 07 — SMTP & IMAP. [§](ENGINEERING-MISSION.md#L1237) | Required | IN PROGRESS | [SMTP dispatcher](../../app/MailCenter/Delivery/ProviderSender.php), [TLS transport](../../app/MailCenter/Transport/SmtpSessionFactory.php) | [Account test](../../tests/Feature/MailCenterCustomAccountTest.php), [TLS fixture](../../tests/Fixtures/mail-transport-integration.php) | Owner DNS proof, SMTP TLS acceptance, Bcc privacy and MIME tested | External provider delivery remains pending. |
| MC-38-08 | Phase 08 — Sender Identity Management. [§](ENGINEERING-MISSION.md#L1239) | Required | IN PROGRESS | [Identity and privacy controls](PRIVACY.md) | [MailCenterIdentityTest](../../tests/Feature/MailCenterIdentityTest.php) | Owner-linked address restrictions and privacy preview tested | Plain-text drafts and connected mailbox addresses only. Provider aliases, delivery and actual headers pending. |
| MC-38-09 | Phase 09 — Privacy & Header Verification. [§](ENGINEERING-MISSION.md#L1241) | Required | IN PROGRESS | [Identity and privacy controls](PRIVACY.md) | [MailCenterIdentityTest](../../tests/Feature/MailCenterIdentityTest.php) | Owner-linked address restrictions and privacy preview tested | Plain-text drafts and connected mailbox addresses only. Provider aliases, delivery and actual headers pending. |
| MC-38-10 | Phase 10 — Email Composer. [§](ENGINEERING-MISSION.md#L1243) | Required | IN PROGRESS | [Architecture](ARCHITECTURE.md) and [Draft editor](../../resources/js/pages/admin/mail-center/drafts.tsx) | [MailCenterDraftTest](../../tests/Feature/MailCenterDraftTest.php) | Owner draft workspace foundation | Full phase criteria pending |
| MC-38-11 | Phase 11 — Mailbox Management. [§](ENGINEERING-MISSION.md#L1245) | Required | IN PROGRESS | [Inbox imports and account access](../../app/MailCenter/Mailbox) | [MailCenterInboxTest](../../tests/Feature/MailCenterInboxTest.php) | Mocked Gmail and Graph import, read state, deduplication and refresh passed | Recent summaries only. Full bodies, incremental sync, folders and live tests pending. |
| MC-38-12 | Phase 12 — Incoming Mail Synchronization. [§](ENGINEERING-MISSION.md#L1247) | Required | IN PROGRESS | [Inbox imports and account access](../../app/MailCenter/Mailbox) | [MailCenterInboxTest](../../tests/Feature/MailCenterInboxTest.php) | Mocked Gmail and Graph import, read state, deduplication and refresh passed | Recent summaries only. Full bodies, incremental sync, folders and live tests pending. |
| MC-38-13 | Phase 13 — Delivery Engine. [§](ENGINEERING-MISSION.md#L1249) | Required | IN PROGRESS | [Delivery service](../../app/MailCenter/Delivery) and [outbox setup](DEPLOYMENT.md) | [MailCenterDeliveryTest](../../tests/Feature/MailCenterDeliveryTest.php) | Owner-confirmed schedule, cancel, independent MIME and retry verified with mock providers | Live delivery, provider quotas, inbound bounces and further providers pending. |
| MC-38-14 | Phase 14 — Scheduling. [§](ENGINEERING-MISSION.md#L1251) | Required | IN PROGRESS | [Delivery service](../../app/MailCenter/Delivery) and [outbox setup](DEPLOYMENT.md) | [MailCenterDeliveryTest](../../tests/Feature/MailCenterDeliveryTest.php) | Owner-confirmed schedule, cancel, independent MIME and retry verified with mock providers | Live delivery, provider quotas, inbound bounces and further providers pending. |
| MC-38-15 | Phase 15 — Attachment Management. [§](ENGINEERING-MISSION.md#L1253) | Required | IN PROGRESS | [Attachment controller](../../app/Http/Controllers/MailCenter/AttachmentController.php) | [MailCenterAttachmentTest](../../tests/Feature/MailCenterAttachmentTest.php) and [MailCenterDeliveryTest](../../tests/Feature/MailCenterDeliveryTest.php) | Encryption, isolated download, blocked MIME and mocked outgoing attachments tested | Dedicated malware scanning, inbound and inline previews, general archive and large-file support pending. |
| MC-38-16 | Phase 16 — Contacts & Templates. [§](ENGINEERING-MISSION.md#L1255) | Required | IN PROGRESS | [Library controller](../../app/Http/Controllers/MailCenter/LibraryController.php) and [CSV](../../app/Http/Controllers/MailCenter/ContactCsvController.php) | [MailCenterLibraryTest](../../tests/Feature/MailCenterLibraryTest.php) and [delivery tests](../../tests/Feature/MailCenterDeliveryTest.php) | Encrypted entries, duplicate checks, consent, and CSV verified | Account-wide contact search and correspondence history pending. |
| MC-38-17 | Phase 17 — Additional Email Providers. [§](ENGINEERING-MISSION.md#L1257) | Required | NOT STARTED | — | — | — | — |
| MC-38-18 | Phase 18 — AI Mail Assistant. [§](ENGINEERING-MISSION.md#L1259) | Required | NOT STARTED | — | — | — | — |
| MC-38-19 | Phase 19 — Domain Verification. [§](ENGINEERING-MISSION.md#L1261) | Required | IN PROGRESS | [DNS diagnostics](../../app/MailCenter/Domains) | [MailCenterDomainTest](../../tests/Feature/MailCenterDomainTest.php) | Native resolver implementation and mocked success/failure tests | Live lookup unverified. SMTP TLS and actual authenticated-message alignment pending. |
| MC-38-20 | Phase 20 — Analytics & Notifications. [§](ENGINEERING-MISSION.md#L1263) | Required | IN PROGRESS | [Statistics](../../app/Http/Controllers/MailCenter/DashboardController.php) | [MailCenterDashboardTest](../../tests/Feature/MailCenterDashboardTest.php) | Owner scope and accurate local counts verified, with recent inbox chart | Live quotas, bounces, notification center and service monitoring pending. |
| MC-38-21 | Phase 21 — Premium UI/UX. [§](ENGINEERING-MISSION.md#L1265) | Required | IN PROGRESS | [Architecture](ARCHITECTURE.md) and [Draft editor](../../resources/js/pages/admin/mail-center/drafts.tsx) | [MailCenterDraftTest](../../tests/Feature/MailCenterDraftTest.php) | Owner draft workspace foundation | Full phase criteria pending |
| MC-38-22 | Phase 22 — Official Logos & Professional Colored Icons. [§](ENGINEERING-MISSION.md#L1267) | Required | IN PROGRESS | [Design system](UI-DESIGN-SYSTEM.md) and [assets](ASSET-LICENSES.md) | [Chromium and axe](../../tests/visual/mail-center-drafts.spec.ts) | Arabic composer is checked in both themes and the chosen theme persists | Broader workflow and official provider branding remain pending. |
| MC-38-23 | Phase 23 — Arabic & English Localization. [§](ENGINEERING-MISSION.md#L1269) | Required | IN PROGRESS | [Architecture](ARCHITECTURE.md) and [Draft editor](../../resources/js/pages/admin/mail-center/drafts.tsx) | [MailCenterDraftTest](../../tests/Feature/MailCenterDraftTest.php) | Owner draft workspace foundation | Full phase criteria pending |
| MC-38-24 | Phase 24 — Security Hardening. [§](ENGINEERING-MISSION.md#L1271) | Required | IN PROGRESS | [Architecture](ARCHITECTURE.md) and [Draft editor](../../resources/js/pages/admin/mail-center/drafts.tsx) | [MailCenterDraftTest](../../tests/Feature/MailCenterDraftTest.php) | Owner draft workspace foundation | Full phase criteria pending |
| MC-38-25 | Phase 25 — Automated Testing. [§](ENGINEERING-MISSION.md#L1273) | Required | IN PROGRESS | [Architecture](ARCHITECTURE.md) and [Draft editor](../../resources/js/pages/admin/mail-center/drafts.tsx) | [MailCenterDraftTest](../../tests/Feature/MailCenterDraftTest.php) | Owner draft workspace foundation | Full phase criteria pending |
| MC-38-26 | Phase 26 — Accessibility Verification. [§](ENGINEERING-MISSION.md#L1275) | Required | IN PROGRESS | [Design system](UI-DESIGN-SYSTEM.md) and [assets](ASSET-LICENSES.md) | [Chromium and axe](../../tests/visual/mail-center-drafts.spec.ts) | Arabic composer is checked in both themes and the chosen theme persists | Broader workflow and official provider branding remain pending. |
| MC-38-27 | Phase 27 — Engineering Documentation. [§](ENGINEERING-MISSION.md#L1277) | Required | IN PROGRESS | [Architecture](ARCHITECTURE.md) and [Draft editor](../../resources/js/pages/admin/mail-center/drafts.tsx) | [MailCenterDraftTest](../../tests/Feature/MailCenterDraftTest.php) | Owner draft workspace foundation | Full phase criteria pending |
| MC-38-28 | Phase 28 — Final Engineering Audit. [§](ENGINEERING-MISSION.md#L1279) | Required | NOT STARTED | — | — | — | — |
| MC-38-29 | Phase 29 — GitHub Final Verification. [§](ENGINEERING-MISSION.md#L1281) | Required | NOT STARTED | — | — | — | — |
| MC-38-30 | Phase 30 — Production Update Package Build. [§](ENGINEERING-MISSION.md#L1283) | Required | NOT STARTED | — | — | — | — |
| MC-38-31 | Phase 31 — Upgrade & Rollback Verification. [§](ENGINEERING-MISSION.md#L1285) | Required | IN PROGRESS | [Database design](DATABASE.md) | [MailCenterSchemaTest](../../tests/Feature/MailCenterSchemaTest.php) and [artifact check](../../scripts/test-update-artifact.php) | Local code upgrade and rollback passed against 1.0.814 and 1.0.808 with isolated SQLite fixtures | Full Mail Center schema and final package pending |
| MC-38-32 | Phase 32 — Official Update Channel Publishing. [§](ENGINEERING-MISSION.md#L1287) | Required | NOT STARTED | — | — | — | — |
| MC-38-33 | Phase 33 — Owner Installation Readiness. [§](ENGINEERING-MISSION.md#L1289) | Required | NOT STARTED | — | — | — | — |
| MC-38-34 | Phase 34 — Final Delivery Report. [§](ENGINEERING-MISSION.md#L1291) | Required | NOT STARTED | — | — | — | — |
| MC-38-35 | نفذ المراحل بصورة متتابعة أو متوازية وفق الاعتماديات الهندسية. [§](ENGINEERING-MISSION.md#L1293) | Required | NOT STARTED | — | — | — | — |
| MC-38-36 | لا تتوقف عند إعداد الخطة. [§](ENGINEERING-MISSION.md#L1295) | Required | NOT STARTED | — | — | — | — |
| MC-38-37 | بعد كل مرحلة مكتملة، طبق سياسة GitHub Persistence Policy. [§](ENGINEERING-MISSION.md#L1297) | Required | NOT STARTED | — | — | — | — |

## 39. بوابات القبول النهائية

| Criterion ID | Requirement | Priority | Implementation Status | Source Code Reference | Test Reference | Verification Evidence | Known Limitations |
| --- | --- | --- | --- | --- | --- | --- | --- |
| MC-39-01 | Mandatory Release Acceptance Gates. [§](ENGINEERING-MISSION.md#L1303) | Required | NOT STARTED | — | — | — | — |
| MC-39-02 | Source Code Implementation: VERIFIED. [§](ENGINEERING-MISSION.md#L1307) | Required | NOT STARTED | — | — | — | — |
| MC-39-03 | Database Migrations: VERIFIED. [§](ENGINEERING-MISSION.md#L1308) | Required | IN PROGRESS | [Database design](DATABASE.md) | [MailCenterSchemaTest](../../tests/Feature/MailCenterSchemaTest.php) and [artifact check](../../scripts/test-update-artifact.php) | Local code upgrade and rollback passed against 1.0.814 and 1.0.808 with isolated SQLite fixtures | Full Mail Center schema and final package pending |
| MC-39-04 | Owner Authorization: VERIFIED. [§](ENGINEERING-MISSION.md#L1309) | Required | NOT STARTED | — | — | — | — |
| MC-39-05 | Sender Identity Separation: VERIFIED. [§](ENGINEERING-MISSION.md#L1310) | Required | IN PROGRESS | [Identity and privacy controls](PRIVACY.md) | [MailCenterIdentityTest](../../tests/Feature/MailCenterIdentityTest.php) | Owner-linked address restrictions and privacy preview tested | Plain-text drafts and connected mailbox addresses only. Provider aliases, delivery and actual headers pending. |
| MC-39-06 | Email Privacy Controls: VERIFIED. [§](ENGINEERING-MISSION.md#L1311) | Required | IN PROGRESS | [Identity and privacy controls](PRIVACY.md) | [MailCenterIdentityTest](../../tests/Feature/MailCenterIdentityTest.php) | Owner-linked address restrictions and privacy preview tested | Plain-text drafts and connected mailbox addresses only. Provider aliases, delivery and actual headers pending. |
| MC-39-07 | Email Provider Integrations: VERIFIED وفق الاختبارات الفعلية. [§](ENGINEERING-MISSION.md#L1312) | Required | BLOCKED | — | — | No authorized live provider credentials in the development environment | Implementation and mock tests can proceed |
| MC-39-08 | Message Composer: VERIFIED. [§](ENGINEERING-MISSION.md#L1313) | Required | NOT STARTED | — | — | — | — |
| MC-39-09 | Mailbox Management: VERIFIED. [§](ENGINEERING-MISSION.md#L1314) | Required | IN PROGRESS | [Inbox imports and account access](../../app/MailCenter/Mailbox) | [MailCenterInboxTest](../../tests/Feature/MailCenterInboxTest.php) | Mocked Gmail and Graph import, read state, deduplication and refresh passed | Recent summaries only. Full bodies, incremental sync, folders and live tests pending. |
| MC-39-10 | AI Assistant: VERIFIED أو موثق كميزة غير مفعلة عند غياب الإعدادات. [§](ENGINEERING-MISSION.md#L1315) | Required | NOT STARTED | — | — | — | — |
| MC-39-11 | Professional Colored Icons: VERIFIED. [§](ENGINEERING-MISSION.md#L1316) | Required | NOT STARTED | — | — | — | — |
| MC-39-12 | Official Provider Logos: VERIFIED. [§](ENGINEERING-MISSION.md#L1317) | Required | NOT STARTED | — | — | — | — |
| MC-39-13 | Asset Licensing: VERIFIED. [§](ENGINEERING-MISSION.md#L1318) | Required | NOT STARTED | — | — | — | — |
| MC-39-14 | Arabic RTL: VERIFIED. [§](ENGINEERING-MISSION.md#L1319) | Required | NOT STARTED | — | — | — | — |
| MC-39-15 | English LTR: VERIFIED. [§](ENGINEERING-MISSION.md#L1320) | Required | NOT STARTED | — | — | — | — |
| MC-39-16 | Responsive UI: VERIFIED. [§](ENGINEERING-MISSION.md#L1321) | Required | NOT STARTED | — | — | — | — |
| MC-39-17 | Security Checks: PASSED. [§](ENGINEERING-MISSION.md#L1322) | Required | NOT STARTED | — | — | — | — |
| MC-39-18 | Automated Tests: PASSED. [§](ENGINEERING-MISSION.md#L1323) | Required | NOT STARTED | — | — | — | — |
| MC-39-19 | Regression Tests: PASSED. [§](ENGINEERING-MISSION.md#L1324) | Required | NOT STARTED | — | — | — | — |
| MC-39-20 | GitHub Push: VERIFIED. [§](ENGINEERING-MISSION.md#L1325) | Required | NOT STARTED | — | — | — | — |
| MC-39-21 | Remote Commit SHA: VERIFIED. [§](ENGINEERING-MISSION.md#L1326) | Required | NOT STARTED | — | — | — | — |
| MC-39-22 | GitHub Actions: PASSED. [§](ENGINEERING-MISSION.md#L1327) | Required | NOT STARTED | — | — | — | — |
| MC-39-23 | Update Package: BUILT. [§](ENGINEERING-MISSION.md#L1328) | Required | NOT STARTED | — | — | — | — |
| MC-39-24 | Package Integrity: VERIFIED. [§](ENGINEERING-MISSION.md#L1329) | Required | NOT STARTED | — | — | — | — |
| MC-39-25 | Upgrade Compatibility: VERIFIED. [§](ENGINEERING-MISSION.md#L1330) | Required | IN PROGRESS | [Database design](DATABASE.md) | [MailCenterSchemaTest](../../tests/Feature/MailCenterSchemaTest.php) and [artifact check](../../scripts/test-update-artifact.php) | Local code upgrade and rollback passed against 1.0.814 and 1.0.808 with isolated SQLite fixtures | Full Mail Center schema and final package pending |
| MC-39-26 | Rollback Procedure: VERIFIED. [§](ENGINEERING-MISSION.md#L1331) | Required | IN PROGRESS | [Database design](DATABASE.md) | [MailCenterSchemaTest](../../tests/Feature/MailCenterSchemaTest.php) and [artifact check](../../scripts/test-update-artifact.php) | Local code upgrade and rollback passed against 1.0.814 and 1.0.808 with isolated SQLite fixtures | Full Mail Center schema and final package pending |
| MC-39-27 | Official Release: PUBLISHED. [§](ENGINEERING-MISSION.md#L1332) | Required | BLOCKED | [Release procedure](UPDATE-CHANNEL.md) | — | No new official Mail Center release while mandatory requirements are open | Live provider credentials, unfinished modules and complete gate evidence are required. |
| MC-39-28 | Official Update Channel: PUBLISHED. [§](ENGINEERING-MISSION.md#L1333) | Required | BLOCKED | [Release procedure](UPDATE-CHANNEL.md) | — | No new official Mail Center release while mandatory requirements are open | Live provider credentials, unfinished modules and complete gate evidence are required. |
| MC-39-29 | Update Discovery: VERIFIED. [§](ENGINEERING-MISSION.md#L1334) | Required | BLOCKED | [Release procedure](UPDATE-CHANNEL.md) | — | No new official Mail Center release while mandatory requirements are open | Live provider credentials, unfinished modules and complete gate evidence are required. |
| MC-39-30 | Owner Installation: READY. [§](ENGINEERING-MISSION.md#L1335) | Required | BLOCKED | [Release procedure](UPDATE-CHANNEL.md) | — | No new official Mail Center release while mandatory requirements are open | Live provider credentials, unfinished modules and complete gate evidence are required. |
| MC-39-31 | Production Installation: NOT PERFORMED. [§](ENGINEERING-MISSION.md#L1336) | Required | VERIFIED | — | — | Work performed on a development branch and disposable runtime | Owner-controlled production action |
| MC-39-32 | إذا تعذر إثبات أي معيار، حدد حالته BLOCKED أو UNVERIFIED أو FAILED مع توضيح السبب. [§](ENGINEERING-MISSION.md#L1338) | Required | NOT STARTED | — | — | — | — |
| MC-39-33 | لا تعتبر التكاملات التي تحتاج بيانات اعتماد خارجية مكتملة وظيفيًا دون اختبارها الحقيقي. [§](ENGINEERING-MISSION.md#L1340) | Required | NOT STARTED | — | — | — | — |

## 40. التقرير النهائي الإلزامي

| Criterion ID | Requirement | Priority | Implementation Status | Source Code Reference | Test Reference | Verification Evidence | Known Limitations |
| --- | --- | --- | --- | --- | --- | --- | --- |
| MC-40-01 | رابط المستودع. [§](ENGINEERING-MISSION.md#L1350) | Required | NOT STARTED | — | — | — | — |
| MC-40-02 | الفرع المستخدم. [§](ENGINEERING-MISSION.md#L1351) | Required | NOT STARTED | — | — | — | — |
| MC-40-03 | رابط Pull Request إن وجد. [§](ENGINEERING-MISSION.md#L1352) | Required | NOT STARTED | — | — | — | — |
| MC-40-04 | عدد Commits. [§](ENGINEERING-MISSION.md#L1353) | Required | NOT STARTED | — | — | — | — |
| MC-40-05 | آخر Remote Commit SHA. [§](ENGINEERING-MISSION.md#L1354) | Required | NOT STARTED | — | — | — | — |
| MC-40-06 | حالة GitHub Actions. [§](ENGINEERING-MISSION.md#L1355) | Required | NOT STARTED | — | — | — | — |
| MC-40-07 | الوظائف المكتملة. [§](ENGINEERING-MISSION.md#L1359) | Required | NOT STARTED | — | — | — | — |
| MC-40-08 | الوظائف المتبقية. [§](ENGINEERING-MISSION.md#L1360) | Required | NOT STARTED | — | — | — | — |
| MC-40-09 | حالة كل مزود بريد. [§](ENGINEERING-MISSION.md#L1361) | Required | NOT STARTED | — | — | — | — |
| MC-40-10 | الوظائف التي تحتاج إعدادات خارجية. [§](ENGINEERING-MISSION.md#L1362) | Required | NOT STARTED | — | — | — | — |
| MC-40-11 | نتائج الاختبارات. [§](ENGINEERING-MISSION.md#L1363) | Required | NOT STARTED | — | — | — | — |
| MC-40-12 | نتائج الفحص الأمني. [§](ENGINEERING-MISSION.md#L1364) | Required | NOT STARTED | — | — | — | — |
| MC-40-13 | نتائج اختبارات الواجهة. [§](ENGINEERING-MISSION.md#L1365) | Required | NOT STARTED | — | — | — | — |
| MC-40-14 | نتائج التحقق من الأيقونات والشعارات والتراخيص. [§](ENGINEERING-MISSION.md#L1366) | Required | NOT STARTED | — | — | — | — |
| MC-40-15 | نسبة الإنجاز المثبتة بمصفوفة القبول. [§](ENGINEERING-MISSION.md#L1367) | Required | NOT STARTED | — | — | — | — |
| MC-40-16 | رقم الإصدار. [§](ENGINEERING-MISSION.md#L1371) | Required | NOT STARTED | — | — | — | — |
| MC-40-17 | Git Tag إن وجد. [§](ENGINEERING-MISSION.md#L1372) | Required | NOT STARTED | — | — | — | — |
| MC-40-18 | رابط الإصدار. [§](ENGINEERING-MISSION.md#L1373) | Required | NOT STARTED | — | — | — | — |
| MC-40-19 | اسم حزمة التحديث. [§](ENGINEERING-MISSION.md#L1374) | Required | NOT STARTED | — | — | — | — |
| MC-40-20 | رابط الحزمة أو معرفها. [§](ENGINEERING-MISSION.md#L1375) | Required | NOT STARTED | — | — | — | — |
| MC-40-21 | حجم الحزمة. [§](ENGINEERING-MISSION.md#L1376) | Required | NOT STARTED | — | — | — | — |
| MC-40-22 | Checksum. [§](ENGINEERING-MISSION.md#L1377) | Required | NOT STARTED | — | — | — | — |
| MC-40-23 | حالة التحقق من سلامة الحزمة. [§](ENGINEERING-MISSION.md#L1378) | Required | NOT STARTED | — | — | — | — |
| MC-40-24 | حالة قناة التحديثات. [§](ENGINEERING-MISSION.md#L1379) | Required | NOT STARTED | — | — | — | — |
| MC-40-25 | دليل اكتشاف التحديث من خلال الآلية الحالية. [§](ENGINEERING-MISSION.md#L1380) | Required | NOT STARTED | — | — | — | — |
| MC-40-26 | نتائج اختبار الترقية. [§](ENGINEERING-MISSION.md#L1381) | Required | NOT STARTED | — | — | — | — |
| MC-40-27 | نتائج اختبار Rollback. [§](ENGINEERING-MISSION.md#L1382) | Required | NOT STARTED | — | — | — | — |
| MC-40-28 | كيفية تسجيل الدخول إلى لوحة المالك. [§](ENGINEERING-MISSION.md#L1388) | Required | NOT STARTED | — | — | — | — |
| MC-40-29 | كيفية الوصول إلى قسم التحديثات الحالي. [§](ENGINEERING-MISSION.md#L1389) | Required | NOT STARTED | — | — | — | — |
| MC-40-30 | كيفية العثور على الإصدار الجديد. [§](ENGINEERING-MISSION.md#L1390) | Required | NOT STARTED | — | — | — | — |
| MC-40-31 | كيفية تثبيت التحديث. [§](ENGINEERING-MISSION.md#L1391) | Required | NOT STARTED | — | — | — | — |
| MC-40-32 | كيفية الوصول إلى NEXVARY Mail Center بعد التثبيت. [§](ENGINEERING-MISSION.md#L1392) | Required | NOT STARTED | — | — | — | — |
| MC-40-33 | كيفية ربط حساب Gmail. [§](ENGINEERING-MISSION.md#L1393) | Required | NOT STARTED | — | — | — | — |
| MC-40-34 | كيفية ربط حساب Outlook. [§](ENGINEERING-MISSION.md#L1394) | Required | NOT STARTED | — | — | — | — |
| MC-40-35 | كيفية إعداد SMTP وIMAP. [§](ENGINEERING-MISSION.md#L1395) | Required | NOT STARTED | — | — | — | — |
| MC-40-36 | كيفية إنشاء هوية إرسال مستقلة. [§](ENGINEERING-MISSION.md#L1396) | Required | NOT STARTED | — | — | — | — |
| MC-40-37 | كيفية إرسال أول رسالة اختبار مصرح بها. [§](ENGINEERING-MISSION.md#L1397) | Required | NOT STARTED | — | — | — | — |
| MC-40-38 | وضح جميع المشكلات والقيود المتبقية بصراحة. [§](ENGINEERING-MISSION.md#L1399) | Required | NOT STARTED | — | — | — | — |
| MC-40-39 | ممنوع إعلان اكتمال المشروع بنسبة 100% إذا كانت هناك معايير إلزامية غير مثبتة أو اختبارات فاشلة. [§](ENGINEERING-MISSION.md#L1401) | Required | NOT STARTED | — | — | — | — |

## 41. الأمر التنفيذي النهائي

| Criterion ID | Requirement | Priority | Implementation Status | Source Code Reference | Test Reference | Verification Evidence | Known Limitations |
| --- | --- | --- | --- | --- | --- | --- | --- |
| MC-41-01 | ابدأ الآن التنفيذ الهندسي الفعلي. [§](ENGINEERING-MISSION.md#L1407) | Required | NOT STARTED | — | — | — | — |
| MC-41-02 | افحص المستودع الرسمي واجلب أحدث نسخة منه. [§](ENGINEERING-MISSION.md#L1409) | Required | NOT STARTED | — | — | — | — |
| MC-41-03 | راجع التعليمات الهندسية والبنية الحالية وقناة التحديثات. [§](ENGINEERING-MISSION.md#L1411) | Required | NOT STARTED | — | — | — | — |
| MC-41-04 | أنشئ خطة قابلة للتتبع داخل المستودع. [§](ENGINEERING-MISSION.md#L1413) | Required | NOT STARTED | — | — | — | — |
| MC-41-05 | انتقل مباشرة إلى التطوير والاختبار والتوثيق. [§](ENGINEERING-MISSION.md#L1415) | Required | NOT STARTED | — | — | — | — |
| MC-41-06 | نفذ Commits وPush بصورة مرحلية. [§](ENGINEERING-MISSION.md#L1417) | Required | NOT STARTED | — | — | — | — |
| MC-41-07 | لا تتوقف بعد كل مهمة لانتظار تعليمات جديدة. [§](ENGINEERING-MISSION.md#L1419) | Required | NOT STARTED | — | — | — | — |
| MC-41-08 | لا تقدم نماذج وهمية. [§](ENGINEERING-MISSION.md#L1421) | Required | NOT STARTED | — | — | — | — |
| MC-41-09 | لا تنشئ أزرارًا بلا وظائف. [§](ENGINEERING-MISSION.md#L1423) | Required | NOT STARTED | — | — | — | — |
| MC-41-10 | لا تستخدم بيانات وهمية في الإنتاج. [§](ENGINEERING-MISSION.md#L1425) | Required | NOT STARTED | — | — | — | — |
| MC-41-11 | لا تدّعِ نجاح اختبارات لم تنفذها. [§](ENGINEERING-MISSION.md#L1427) | Required | NOT STARTED | — | — | — | — |
| MC-41-12 | لا تدّعِ أن تكاملًا خارجيًا يعمل دون دليل. [§](ENGINEERING-MISSION.md#L1429) | Required | NOT STARTED | — | — | — | — |
| MC-41-13 | عند وجود عائق خارجي حقيقي، وثقه واستمر في تنفيذ الوحدات المستقلة عنه. [§](ENGINEERING-MISSION.md#L1431) | Required | NOT STARTED | — | — | — | — |
| MC-41-14 | بعد اكتمال التطوير، ابنِ حزمة التحديث الرسمية وانشرها في قناة التحديثات الحالية، وتحقق من جاهزيتها للتثبيت اليدوي بواسطة المالك. [§](ENGINEERING-MISSION.md#L1433) | Required | NOT STARTED | — | — | — | — |
| MC-41-15 | BUILD A REAL ENTERPRISE-GRADE EMAIL MANAGEMENT PLATFORM. [§](ENGINEERING-MISSION.md#L1439) | Required | NOT STARTED | — | — | — | — |
| MC-41-16 | IMPLEMENT AUTHORIZED INDEPENDENT SENDER IDENTITIES. [§](ENGINEERING-MISSION.md#L1441) | Required | NOT STARTED | — | — | — | — |
| MC-41-17 | PROTECT EMAIL PRIVACY AND SECURITY. [§](ENGINEERING-MISSION.md#L1443) | Required | NOT STARTED | — | — | — | — |
| MC-41-18 | USE PROFESSIONAL COLORED ICONS AND AUTHENTIC PROVIDER LOGOS. [§](ENGINEERING-MISSION.md#L1445) | Required | NOT STARTED | — | — | — | — |
| MC-41-19 | PRESERVE ALL EXISTING NEXVARY WEBSITE FUNCTIONALITY. [§](ENGINEERING-MISSION.md#L1447) | Required | NOT STARTED | — | — | — | — |
| MC-41-20 | COMMIT AND PUSH EVERY COMPLETED ENGINEERING MILESTONE TO GITHUB. [§](ENGINEERING-MISSION.md#L1449) | Required | NOT STARTED | — | — | — | — |
| MC-41-21 | BUILD AND VERIFY THE OFFICIAL UPDATE PACKAGE. [§](ENGINEERING-MISSION.md#L1451) | Required | NOT STARTED | — | — | — | — |
| MC-41-22 | PUBLISH THE UPDATE TO THE EXISTING OFFICIAL UPDATE CHANNEL. [§](ENGINEERING-MISSION.md#L1453) | Required | NOT STARTED | — | — | — | — |
| MC-41-23 | VERIFY OWNER INSTALLATION READINESS. [§](ENGINEERING-MISSION.md#L1455) | Required | NOT STARTED | — | — | — | — |
| MC-41-24 | DO NOT STOP AT CODE COMPLETION. [§](ENGINEERING-MISSION.md#L1457) | Required | NOT STARTED | — | — | — | — |
| MC-41-25 | DO NOT STOP AT GITHUB PUSH. [§](ENGINEERING-MISSION.md#L1459) | Required | NOT STARTED | — | — | — | — |
| MC-41-26 | DO NOT STOP AT PULL REQUEST CREATION. [§](ENGINEERING-MISSION.md#L1461) | Required | NOT STARTED | — | — | — | — |
| MC-41-27 | DO NOT AUTOMATICALLY INSTALL THE UPDATE ON THE LIVE WEBSITE. [§](ENGINEERING-MISSION.md#L1463) | Required | NOT STARTED | — | — | — | — |
| MC-41-28 | THE OWNER RETAINS FULL CONTROL OVER PRODUCTION INSTALLATION. [§](ENGINEERING-MISSION.md#L1465) | Required | NOT STARTED | — | — | — | — |
| MC-41-29 | DELIVER WORKING SOFTWARE, VERIFIED ENGINEERING EVIDENCE, AND A RELEASE READY FOR OWNER-CONTROLLED INSTALLATION. [§](ENGINEERING-MISSION.md#L1467) | Required | NOT STARTED | — | — | — | — |
| MC-41-30 | **BEGIN AUTONOMOUS ENGINEERING EXECUTION NOW.** [§](ENGINEERING-MISSION.md#L1469) | Required | NOT STARTED | — | — | — | — |

### Standalone 2.1 final verification scope

See the [V1 final engineering pass](V1-ACCEPTANCE-MATRIX.md#standalone-21-final-engineering-pass) for the simulated scheduled notice, owner-specific retention, approved Gmail alias, private metadata copies and branded template confirmation. This automated evidence leaves the live-provider criteria open.

## Standalone 2.1 recovery evidence

Evidence for editable category layouts, document-level PDF cleaning, independent recipient sign-in, TXT-verified reader domains and the separate scheduler launcher is recorded in the [Standalone 2.1 checkpoint](STANDALONE-2.1-CHECKPOINT.md). The provider and real-client rows require actual authorized mailboxes and client evidence. The original criteria and totals continue to apply.
