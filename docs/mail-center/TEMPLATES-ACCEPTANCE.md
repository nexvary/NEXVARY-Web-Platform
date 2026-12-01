# Templates acceptance

| Requirement | Evidence and status |
| --- | --- |
| Standalone rich authoring, sanitized storage, composer integration and feature switch | Verified by `MailCenterLibraryTest::test_standalone_rich_templates_are_sanitized_before_storage_and_composition`. New rich templates are opt-in at authoring time and available only in Standalone. Set `NEXVARY_MAIL_RICH_TEMPLATES=false` to disable authoring new rich templates. |
| Existing templates, owner scope and Website editing behavior | Verified in the 97-test Mail Center, formatted body and edition isolation run (2,598 assertions). TypeScript, ESLint, Pint and the production asset build also succeeded. |
| Browser editing in Arabic RTL and English LTR, mobile and accessibility | Exercise the template editor and composer with assistive technology and browser fixtures. |
| Catalog of 100 distinct templates, search across the catalog, favorites, duplication and import/export | The 100 bilingual entries, catalog search, category filter, owner-scoped favorites, editable copies and single-template JSON import and export are implemented. |
| Account branding, autosave and client rendering across Gmail, Outlook, Apple Mail, Thunderbird and mobile | Pending implementation or provider and client evidence. |

## Phase II authoring

The owner can duplicate a saved template or use a saved draft to prefill a new template. Source navigation is read-only and owner-scoped. Draft prefill copies only subject, body and body format. The focused Laravel suites passed 15 tests with 402 assertions. The rich-template save and composer handoff passed on desktop and Android Chromium in a disposable HTTPS fixture. Firefox, WebKit and the rest of the catalog and designer criteria are pending.

## Standalone 2.1 catalog

The [catalog source](../../resources/mail-center/professional-templates.tsv) has one stable ID per row with an approved category, English subject and body, and Arabic subject and body. Each of the 100 IDs uses original NEXVARY application content authored for this catalog. All entries use the application's terms. None require third-party template attribution or carry third-party assets. Catalog content uses editable placeholders and is converted to a paragraph in the existing visual editor, then stored through the same formatted-body sanitizer as other rich templates. The sender generates text alternatives through the existing formatted-body pipeline. The editor uses the locked Tiptap 3.35.1 and ProseMirror packages under MIT. Vite emits their dependency notices in `public/build/third-party-licenses.txt`. No new editor package is required for this catalog.

In **Mail Center → Templates → New template**, select English or Arabic and open **Professional template catalog**. Search subject or body, choose a category, or narrow the results to favorites. **Edit this template** copies the selected entry into the new template form. Saving creates an owner-scoped item that can be opened in the composer. Favorites are persisted per owner using the existing library table. The rich-template switch hides the catalog and disables its favorite endpoint. Website retains its original category starters.

`php artisan test --compact --filter='MailCenterLibraryTest|StandaloneEditionTest|FormattedMailBodyTest'` passed 12 tests with 384 assertions. The test inventory verifies both languages, the 13 categories, 100 distinct subjects and bodies per language, owner scope, repeated favorite requests, the off switch and Website isolation. TypeScript, ESLint and the Vite build passed. These checks use synthetic data. Rendering across actual mail clients and the remaining designer, portability and branding criteria remain open.

`npx playwright test tests/visual/mail-center-drafts.spec.ts -g 'Standalone owner (creates a rich template|issues a link)' --workers 1 --retries 0` passed four checks on desktop and Android Chromium over loopback TLS. The catalog exercise selects Arabic, searches across categories, persists a favorite, filters to favorites, opens an editable copy, applies bold text, saves it, and opens that template in the composer.

### Template JSON portability

An owner can download a saved template as JSON and import it as a new copy. Import accepts a bounded NEXVARY template file, validates the category, locale, subject and body, and applies the same rich HTML sanitizer as normal editing. A file cannot set the owner or create a draft or delivery. The feature suite passed 10 tests with 336 assertions for `php artisan test --compact --filter='MailCenterLibraryTest|FormattedMailBodyTest'`. Desktop and Android Chromium both passed the isolated TLS round trip through the normal Templates page. Bulk export, designer autosave and real-client rendering remain open.
