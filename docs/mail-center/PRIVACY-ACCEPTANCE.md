# Privacy and Sender Identity acceptance

| Requirement | Evidence and status |
| --- | --- |
| Scope sender and Reply-To to the owner’s linked accounts, preview the selected identity and bind review to the delivery revision | Exercised by the identity and delivery feature suites using simulated providers. |
| Inspect filename text and cross-account references | The Standalone inspector flags recognizable secrets or NEXVARY references in filenames and masks sensitive matches in the preview. It warns when draft text or the selected signature references another linked address, without querying other owners' accounts. The integration test verifies these checks and the switch-off path. |
| Preserve normal review and delivery with add-on disabled | Included in the 97-test Mail Center, formatted body and edition suite (2,606 assertions). |
| Deep file metadata and embedded image review, provider-authorized aliases, per-account default identity and live raw headers | Pending. Delivered header evidence requires authorized staging accounts. |
| Mobile/browser accessibility, package and rollback | Pending. |

## Phase II composer identity selection

The saved draft offers active identities for the owner's enabled, send-capable mailboxes. Selection opens the existing privacy review with the chosen identity and its current delivery confirmation. Identity credentials and signatures are absent from the chooser payload. The identity, draft and delivery suites passed 30 tests with 832 assertions. Provider aliases and raw delivered-header review remain pending.
