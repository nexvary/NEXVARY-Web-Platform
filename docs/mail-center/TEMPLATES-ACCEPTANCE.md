# Templates acceptance

| Requirement | Evidence and status |
| --- | --- |
| Standalone rich authoring, sanitized storage, composer integration and feature switch | Verified by `MailCenterLibraryTest::test_standalone_rich_templates_are_sanitized_before_storage_and_composition`. New rich templates are opt-in at authoring time and available only in Standalone. Set `NEXVARY_MAIL_RICH_TEMPLATES=false` to disable authoring new rich templates. |
| Existing templates, owner scope and Website editing behavior | Verified in the 97-test Mail Center, formatted body and edition isolation run (2,598 assertions). TypeScript, ESLint, Pint and the production asset build also succeeded. |
| Browser editing in Arabic RTL and English LTR, mobile and accessibility | Exercise the template editor and composer with assistive technology and browser fixtures. |
| Catalog of 100 distinct templates, search across the catalog, favorites, duplication and import/export | Pending implementation and catalog review. |
| Account branding, autosave and client rendering across Gmail, Outlook, Apple Mail, Thunderbird and mobile | Pending implementation or provider and client evidence. |
