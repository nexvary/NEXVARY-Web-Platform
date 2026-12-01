# Standalone add-on integration

| Add-on | Development scope and switch |
| --- | --- |
| Rich templates | The library uses the composer editor and the formatted-body sanitizer. Templates prefill drafts without creating a delivery. `NEXVARY_MAIL_RICH_TEMPLATES=false` disables new rich-template authoring. Existing rich templates remain editable and usable. |
| Privacy inspector | The optional checks run inside the existing review page. `NEXVARY_MAIL_PRIVACY_INSPECTOR=false` disables those checks. The existing identity preview and delivery confirmation remain available. |
| Confidential access | `NEXVARY_MAIL_CONFIDENTIAL` defaults to false. The HTTPS reader validates the configured host and consumes an opening on an explicit POST. Owners can issue and revoke optionally password-protected links for saved drafts and their supported attachments. Email notifications are pending. |

Integration acceptance still requires browser evidence for combined use, confirmation that confidential notifications carry only access instructions, and regressions for SMTP, IMAP, scheduling and attachments with each switch disabled. The proposed 2.1.0 update requires qualification through the Standalone signed channel, including a data-preservation upgrade and rollback drill.

## Phase II integration evidence

This branch combines the three feature branches for testing. The standard delivery and staging tests use simulated providers. The suite exercises normal delivery, a selected authorized sender, template authoring and application, and the independent reader. End-to-end confidential notification, combined confidential template and attachments, account branding isolation and complete module disablement remain pending.

The full local Laravel suite passed 219 tests with 24,208 assertions. The public reader test includes GET and HEAD without redemption, one-time HTTPS POST and rejection of other hosts. An eight-process SQLite race verified exactly one successful redemption. TypeScript, ESLint, Vite, npm and Composer advisory checks, and the original 913-row matrix check passed. The new rich-template owner flow passed on desktop and Android Chromium over disposable loopback TLS. The initial hosted run verified the template workflow on Chromium, Firefox and WebKit. The owner-to-guest link workflow passed on desktop and Android Chromium locally and is included in the hosted fixture.

The scheduler runs in process while retaining the shared runtime lock. The isolated launcher checks and 28 Laravel delivery, staging and isolation tests passed. The full Release Gate passed on the scheduler change. The original static check remains intact. Existing installations require separate review of the bootstrap agent rollout.

## Owner module controls

In Standalone, **Mail Center → Modules** exposes independent controls for Professional templates, Privacy inspector and Confidential reader. The environment values supply the defaults until the owner sets a module. Owner choices persist in the Standalone database with an audit event and take effect on the next request with the same cached routes. The Website edition has no module settings page or confidential reader. Existing rich templates remain usable with the catalog disabled. Turning off the confidential reader prevents issuance and opening until it is enabled again. Expiry continues during that time.

`php artisan test --compact --filter='MailCenterModulesTest|StandaloneEditionTest|MailCenterConfidentialTest|MailCenterIdentityTest|MailCenterLibraryTest'` passed 23 tests with 901 assertions. The new feature test verifies all eight combinations, edit authorization, persisted settings, Website isolation and absence of a dependency on the confidential environment default for route registration.

The full npm audit initially reported a newly published Windows command-injection advisory in the ESLint development dependency `cross-spawn`. The targeted lockfile update resolved `cross-spawn` to 7.1.2. Clean `npm ci`, the full `npm audit --audit-level=high`, TypeScript, ESLint and Vite passed after the update.

The combined Standalone browser selection passed eight Chromium checks on desktop and Android over loopback TLS. It covers the catalog, protected reader, PNG privacy copy and persistence of each module switch from the owner console. The hosted add-on workflow also runs the workflows on Firefox and WebKit and retains screenshots of the synthetic sessions.

The combined regression passed 226 Laravel tests and 24,718 assertions. The separate SMTP/IMAP socket fixture passed over loopback TLS with synthetic mailboxes, including STARTTLS, TLS login, fetch and download, flags, attachment bytes, MIME delivery and Bcc privacy. This evidence is independent of the live-provider gate.

The latest expansion passed 227 Laravel tests with 24,757 assertions. The Standalone browser selection passed ten Chromium checks over loopback TLS on desktop and Android, including sanitized template previews, JSON portability, protected rich messages and attachments, PNG consent, owner module switches and the daily mailbox flow with simulated provider headers. The PHP and browser fixtures use synthetic values. TypeScript, ESLint, Vite, Pint, npm audit, Composer audit and the static security gate all passed.
