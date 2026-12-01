# Templates acceptance

| Requirement | Evidence and status |
| --- | --- |
| Standalone rich authoring, sanitized storage, composer integration and feature switch | Verified by `MailCenterLibraryTest::test_standalone_rich_templates_are_sanitized_before_storage_and_composition`. New rich templates are opt-in at authoring time and available only in Standalone. Set `NEXVARY_MAIL_RICH_TEMPLATES=false` to disable authoring new rich templates. |
| Existing templates, owner scope and Website editing behavior | Verified in the 97-test Mail Center, formatted body and edition isolation run (2,598 assertions). TypeScript, ESLint, Pint and the production asset build also succeeded. |
| Browser editing in Arabic RTL and English LTR, mobile and accessibility | Exercise the template editor and composer with assistive technology and browser fixtures. |
| Catalog of 100 distinct templates, search across the catalog, favorites, duplication and import/export | The 100 bilingual entries, catalog search, category filter, owner-scoped favorites, editable copies and single-template JSON import and export are implemented. |
| Account branding, autosave and client rendering across Gmail, Outlook, Apple Mail, Thunderbird and mobile | Desktop and mobile authoring previews are implemented. Per-account branding, autosave and actual mail client evidence remain open. |

## Phase II authoring

The owner can duplicate a saved template or use a saved draft to prefill a new template. Source navigation is read-only and owner-scoped. Draft prefill copies only subject, body and body format. The focused Laravel suites passed 15 tests with 402 assertions. The rich-template save and composer handoff passed on desktop and Android Chromium in a disposable HTTPS fixture. Firefox, WebKit and the rest of the catalog and designer criteria are pending.

## Standalone 2.1 catalog

The [catalog source](../../resources/mail-center/professional-templates.tsv) has one stable ID per row with an approved category, English subject and body, and Arabic subject and body. Each of the 100 IDs uses original NEXVARY application content authored for this catalog. All entries use the application's terms. None require third-party template attribution or carry third-party assets. Catalog content uses editable placeholders and is converted to a paragraph in the existing visual editor, then stored through the same formatted-body sanitizer as other rich templates. The sender generates text alternatives through the existing formatted-body pipeline. The editor uses the locked Tiptap 3.35.1 and ProseMirror packages under MIT. Vite emits their dependency notices in `public/build/third-party-licenses.txt`. No new editor package is required for this catalog.

In **Mail Center → Templates → New template**, select English or Arabic and open **Professional template catalog**. Search subject or body, choose a category, or narrow the results to favorites. **Edit this template** copies the selected entry into the new template form. Saving creates an owner-scoped item that can be opened in the composer. Favorites are persisted per owner using the existing library table. The rich-template switch hides the catalog and disables its favorite endpoint. Website retains its original category starters.

`php artisan test --compact --filter='MailCenterLibraryTest|StandaloneEditionTest|FormattedMailBodyTest'` passed 12 tests with 384 assertions. The test inventory verifies both languages, the 13 categories, 100 distinct subjects and bodies per language, owner scope, repeated favorite requests, the off switch and Website isolation. TypeScript, ESLint and the Vite build passed. These checks use synthetic data. Rendering across actual mail clients and the remaining designer, portability and branding criteria remain open.

`npx playwright test tests/visual/mail-center-drafts.spec.ts -g 'Standalone owner (creates a rich template|issues a link)' --workers 1 --retries 0` passed four checks on desktop and Android Chromium over loopback TLS. The catalog exercise selects Arabic, searches across categories, persists a favorite, filters to favorites, opens an editable copy, applies bold text, saves it, and opens that template in the composer.

### Template JSON portability

An owner can download a saved template as JSON and import it as a new copy. Import accepts a bounded NEXVARY template file, validates the category, locale, subject and body, and applies the same rich HTML sanitizer as normal editing. A file cannot set the owner or create a draft or delivery. The feature suite passed 10 tests with 336 assertions for `php artisan test --compact --filter='MailCenterLibraryTest|FormattedMailBodyTest'`. Desktop and Android Chromium both passed the isolated TLS round trip through the normal Templates page. Bulk export, designer autosave and real-client rendering remain open.

### Email rendering preview

**Email preview** renders the current template at desktop or mobile width, via the normal server sanitizer. Formatted templates also show the generated plain-text alternative. The preview drops active links and images, never sends or saves a message, and shows an explicit refresh after the source changes. It is a preview of the application HTML and plain text. Actual client rendering remains open.

The original templates share the repository's proprietary application license. Editor and layout options reviewed were [Tiptap](https://github.com/ueberdosis/tiptap/blob/main/LICENSE.md), [MJML](https://github.com/mjmlio/mjml/blob/master/LICENSE.md) and [Cerberus](https://github.com/emailmonday/Cerberus/blob/main/LICENSE), all MIT. The implementation reuses the installed Tiptap editor and current email sanitizer. No MJML runtime, Cerberus layout or third-party asset is bundled in the catalog.

### Revision-aware autosave

Enable **Autosave edits** on a saved Standalone template. The editor saves after one second of inactivity. Invalid edits remain in the editor. A concurrent update returns a conflict and preserves the unsaved edits in the current editor for copying. Existing template validation and HTML sanitization apply to both manual and automatic saves. `php artisan test --filter=MailCenterLibraryTest` passed 11 tests with 351 assertions, including stale write rejection, owner isolation and module-off coverage. TypeScript passed.

### Branded rich templates

Catalog copies start with editable heading and body blocks. Each mailbox can opt in to its own heading, accent, font, letter/card/banner layout, logo and seal in **Sender identities**. Logos and seals are bounded local PNG or JPEG files. They are cleaned on upload and included as inline attachments with opaque content IDs. The confirmation binds the visual profile to the draft, and an edit to the profile invalidates stale approval. The body has a plain-text alternative. The simulated Gmail delivery test verifies MIME CID references and multipart/related. Actual rendering in supported recipients' email clients remains to be verified.

The Arabic editor scenario selects the actual heading text inside the editable document. This keeps the exact selected-text and persisted markup assertions while excluding the rendered block boundary from the browser selection. Desktop and Android Chromium passed the complete fixture through export, import and composer handoff.

### Category-specific layouts

All 13 catalog categories now have original editable layouts with distinct combinations of heading treatments, callouts, quoted leads, ruled sections, notes and ordered or unordered detail blocks. All 100 source entries keep their bilingual subject and text. The editor can change the appearance of the current heading or paragraph. The sanitized browser preview uses the same approved treatments that the outgoing HTML renders as fixed inline styles. Mailbox letter, card and banner branding continues to wrap the content separately.

The focused Laravel catalog, delivery, module isolation and formatting suites passed 37 tests with 1,310 assertions. Desktop and Android Chromium checked the Arabic styled catalog, a style change in the editor, the preview, persisted rich text and composer handoff. Client rendering in actual Gmail, Outlook, Apple Mail and Thunderbird remains open.
