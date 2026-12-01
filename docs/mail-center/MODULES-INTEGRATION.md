# Standalone add-on integration

| Add-on | Development scope and switch |
| --- | --- |
| Rich templates | The library uses the composer editor and the formatted-body sanitizer. Templates prefill drafts without creating a delivery. `NEXVARY_MAIL_RICH_TEMPLATES=false` disables new rich-template authoring. Existing rich templates remain editable and usable. |
| Privacy inspector | The optional checks run inside the existing review page. `NEXVARY_MAIL_PRIVACY_INSPECTOR=false` disables those checks. The existing identity preview and delivery confirmation remain available. |
| Confidential access | `NEXVARY_MAIL_CONFIDENTIAL` defaults to false. The HTTPS reader validates the configured host and consumes an opening on an explicit POST. Owners can issue and revoke optionally password-protected links for saved drafts without attachments. Email notifications are pending. |

Integration acceptance still requires browser evidence for combined use, confirmation that confidential notifications carry only access instructions, and regressions for SMTP, IMAP, scheduling and attachments with each switch disabled. The proposed 2.1.0 update requires qualification through the Standalone signed channel, including a data-preservation upgrade and rollback drill.

## Phase II integration evidence

This branch combines the three feature branches for testing. The standard delivery and staging tests use simulated providers. The suite exercises normal delivery, a selected authorized sender, template authoring and application, and the independent reader. End-to-end confidential notification, combined confidential template and attachments, account branding isolation and complete module disablement remain pending.

The full local Laravel suite passed 219 tests with 24,208 assertions. The public reader test includes GET and HEAD without redemption, one-time HTTPS POST and rejection of other hosts. An eight-process SQLite race verified exactly one successful redemption. TypeScript, ESLint, Vite, npm and Composer advisory checks, and the original 913-row matrix check passed. The new rich-template owner flow passed on desktop and Android Chromium over disposable loopback TLS. The initial hosted run verified the template workflow on Chromium, Firefox and WebKit. The owner-to-guest link workflow passed on desktop and Android Chromium locally and is included in the hosted fixture.

The scheduler runs in process while retaining the shared runtime lock. The isolated launcher checks and 28 Laravel delivery, staging and isolation tests passed. The full Release Gate passed on the scheduler change. The original static check remains intact. Existing installations require separate review of the bootstrap agent rollout.
