# Privacy and Sender Identity acceptance

| Requirement | Evidence and status |
| --- | --- |
| Scope sender and Reply-To to the owner’s linked accounts, preview the selected identity and bind review to the delivery revision | Exercised by the identity and delivery feature suites using simulated providers. |
| Inspect filename text and cross-account references | The Standalone inspector flags recognizable secrets or NEXVARY references in filenames and masks sensitive matches in the preview. It warns when draft text or the selected signature references another linked address, without querying other owners' accounts. The integration test verifies these checks and the switch-off path. |
| Preserve normal review and delivery with add-on disabled | Included in the 97-test Mail Center, formatted body and edition suite (2,606 assertions). |
| Deep file metadata and embedded image review, provider-authorized aliases, per-account default identity and live raw headers | PNG text, EXIF and timestamp inspection and a consented clean copy are verified. A per-mailbox default identity is verified for Standalone. Remaining formats, provider aliases and delivered headers remain open. |
| Mobile/browser accessibility, package and rollback | Pending. |

## Phase II composer identity selection

The saved draft offers active identities for the owner's enabled, send-capable mailboxes. Selection opens the existing privacy review with the chosen identity and its current delivery confirmation. Identity credentials and signatures are absent from the chooser payload. The identity, draft and delivery suites passed 30 tests with 832 assertions. Provider aliases and raw delivered-header review remain pending.

## Standalone 2.1 PNG metadata

With the inspector enabled, **Privacy preview → Attachment details** reports the presence of PNG text, EXIF or timestamp chunks without exposing their values. An explicitly confirmed download removes those chunks from a separate PNG. The saved draft and the original attachment retain their bytes and delivery review. To send the cleaned copy, replace the original attachment in the draft and confirm the updated review. The parser checks chunk bounds, CRCs and the image end, preserves the other chunks and does not decode or re-encode image pixels. PNG color profiles and other unlisted chunks are retained. Other attachment formats and metadata embedded in image pixels are outside this check.

`php artisan test --compact --filter='MailCenterIdentityTest|MailCenterAttachmentTest|MailCenterDeliveryTest|StandaloneEditionTest'` passed 31 tests with 894 assertions using synthetic data. The PNG test verifies scope, consent, no-store download, malformed inputs, original bytes and both switch-off and Website isolation. `npx playwright test tests/visual/mail-center-drafts.spec.ts -g 'Standalone owner cleans a PNG copy' --workers 1 --retries 0` passed on desktop and Android Chromium over disposable loopback TLS. No provider email or delivered headers were involved.

### Default identity per mailbox

In **Mail Center → Sender identities**, expand an active identity and choose **Make mailbox default**. The privacy review applies that mailbox's available default when no explicit identity was selected. Reply drafts prefer the source mailbox. A disabled identity falls back to an available identity. The owner's explicit selection and fresh delivery confirmation still govern delivery. Disabling the privacy module suspends the preference.

`php artisan test --compact --filter='MailCenterIdentityTest|MailCenterDeliveryTest|MailCenterModulesTest'` passed 28 tests with 1,080 assertions, including two mailboxes, a foreign owner, an explicit override, a reply draft and a disabled identity. The privacy workflow passed on desktop and Android Chromium over isolated TLS, including persistence of the owner selection after reload.

### Provider header summary

With the privacy module enabled, **Inbox → Provider message headers** summarizes the names of returned routing and authentication headers and counts the supplied `Received` lines. The current raw viewer remains available when the module is off. The summary does not infer SPF, DKIM or DMARC outcomes or claim to recreate missing headers. The Gmail feature fixture verified case-insensitive names, repeated relay entries, authorization and module-off behavior. Mail sent to authorized real test inboxes is still required for delivered-header evidence.

### Extended attachment metadata cleaning

The owner can inspect JPEG EXIF/XMP, IPTC and comments, and core, custom and application properties in DOCX, XLSX and PPTX. Downloads are separate copies and require explicit confirmation. JPEG scan bytes are kept and EXIF orientation is removed with the rest of EXIF. Office property parts are replaced while leaving document content unchanged. Signed, encrypted or structurally invalid packages are refused. This does not redact document text, tracked changes, embedded media, PDF metadata or unrecognized metadata fields.

`php artisan test --filter='MailCenter(AttachmentMetadata|Identity|Attachment)Test'` passed 9 tests with 251 assertions, including byte preservation and signed document refusal.

### Gmail sender aliases

An owner may enter an existing Gmail Send mail as address on a Standalone identity. The application requires an exact accepted entry from the linked mailbox's Gmail SendAs endpoint before saving and again before provider submission. Unavailable, pending and withdrawn entries fail closed. Other transports retain their scoped primary From addresses. `php artisan test --filter='MailCenter(Identity|Delivery|Draft)Test'` passed 33 tests with 935 assertions, including one simulated accepted send and a subsequent provider-side withdrawal.

### PDF document metadata

With qpdf 12 installed in the Standalone FPM image, the inspector reports document information and catalog XMP without returning metadata values. A confirmed download is a separate copy checked again after rewriting. Signed, encrypted, malformed and incrementally saved PDFs are refused. PDF modification dates, embedded media and attachments, page content and unrecognized metadata can remain. The original attachment is retained. The UI reports when inspection is unavailable.

`php tests/standalone/pdf-metadata.php` passed in the PHP 8.4.28 and qpdf 12.3.2 image with networking disabled. The fixture checked the cleaned copy with qpdf and compared the page stream, then verified refusal of signature dictionaries, encryption and incremental revisions. QPDF is Apache-2.0. Work must qualify a runtime image with qpdf before enabling this path on Montreal.

Microsoft Graph's delegated shared-mail permission and mailbox proxy-address properties do not establish per-address Send As authorization. Microsoft and other provider aliases remain limited to verified sender methods available through their official interfaces. Live delivered headers and client behavior require approved staging mailboxes.
