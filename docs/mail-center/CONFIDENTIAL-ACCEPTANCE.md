# Confidential Mail acceptance

| Requirement | Evidence and status |
| --- | --- |
| Encrypt content at rest and store a digest of a random 256-bit token | Verified by `MailCenterConfidentialTest` on SQLite. |
| Start expiry at creation or first confirmed use, apply an absolute 30-day cap and enforce usage limits | Covered by clock-controlled and sequential redemption tests. The conditional write enforces the open limit in the database. Concurrent writers are covered by the eight-process SQLite fixture below. |
| Owner-scoped revocation and Website isolation | Covered by the SQLite confidential-message feature suite. The service defaults to disabled and the migration only runs in Standalone. |
| Secure browser reader and separate recipient confirmation, notification-only delivery, scheduling and compose integration | HTTPS reader and manual issuance from a saved draft are verified. Recipient identification, notifications and scheduling are pending. |
| Password and OTP, recipient binding, protected attachments, audit trail and custom domains | Password, encrypted attachment access and identifier-only audit events are verified. OTP, recipient binding and custom domains remain pending. HTTPS and owner dashboard coverage is recorded below. |
| Browser, cross-browser accessibility, update and rollback | Pending. No release candidate is qualified. |

The broader Mail Center, formatted body and edition regression run passed 100 tests with 2,592 assertions. Pint passed for all changed PHP files.

## Phase II recipient reader

An opt-in Standalone route accepts a token in an explicit HTTPS form submission on the configured host. The issued link format is `/confidential/read#<token>`. The browser removes the fragment before submission. GET and HEAD do not consume an opening. The response prohibits caching, referrers, indexing and images, and renders subject and body as escaped text. The SQLite feature suite verified these controls, wrong-host and HTTP rejection, Arabic directionality and token reuse (8 tests including edition regression, 120 assertions).

Recipient binding, attachment download, OTP, password protection and custom domains remain pending.

The concurrent redemption fixture ran eight independent PHP processes against one SQLite database. Exactly one obtained the content for a one-open token. Run it with `python3 tests/standalone/confidential-race.py` after installing the locked PHP dependencies.

## Owner issuance and revocation

With the confidential feature enabled, an owner can create an expiring text-only link from their own saved draft and copy it from the confidential dashboard. The dashboard shows status, deadline and opening count and accepts owner-scoped revocation. The link is displayed on the first dashboard request from an encrypted flash value. Issuance sends no email. Drafts with attachments are rejected for this path.

The confidential and edition suites passed 9 tests with 170 assertions, including ownership, single disclosure, revocation, an empty delivery queue, and rejection of later reads. The standalone owner-to-guest flow passed on desktop and Android Chromium over loopback TLS. Automatic email notifications, scheduling, rich content, attachments, and retention and extension policies remain open.

## Standalone 2.1 protected rich reader

The owner can create a link from a saved formatted draft, choose a duration in minutes, hours or days, and set an optional password. The reader preserves approved formatting and disables hyperlinks and images. The password hash is inside the encrypted payload. A missing or wrong password returns the generic unavailable screen and leaves the opening count and first-open expiry untouched. The atomic update checks revocation, expiry and available openings again after password verification. Previously issued text links still open using their existing behavior.

`php artisan test --compact --filter='MailCenterConfidentialTest|StandaloneEditionTest|FormattedMailBodyTest'` passed 11 tests with 218 assertions. The feature checks use SQLite and synthetic data. `python3 tests/standalone/confidential-race.py` verified that exactly one of eight processes using the same correct password obtained a one-open message. `npx playwright test tests/visual/mail-center-drafts.spec.ts -g 'Standalone owner (creates a rich template|issues a link)' --workers 1 --retries 0` passed four checks on desktop and Android Chromium over disposable loopback TLS, including a password-protected formatted message and denial of replay.

Email notices, delivery scheduling, OTP, recipient binding, retention and verified custom domains remain open.

### Protected attachments

The confidential reader can now include supported attachments from the saved draft. It encrypts a copy with the confidential payload. After a successful opening, files download from the same browser session for up to ten minutes, subject to message expiry, revocation and the module setting. The download uses a POST and neither exposes the access token nor consumes a second opening. The latest successful opening with attachments in a session replaces its preceding download grant. Removing the source attachment from the draft leaves the issued copy intact. Issuing the link remains a manual operation without an email delivery.

`php artisan test --compact --filter='MailCenterConfidentialTest|MailCenterAttachmentTest|StandaloneEditionTest'` passed 13 tests with 273 assertions. The protected-file regression verifies encryption, a separate copy, missing password, missing session, wrong file index, grant expiry, immediate denial after revocation and byte-for-byte download. Desktop and Android Chromium reproduced the complete owner-to-reader path over loopback TLS, including a protected attachment and denial of a second opening. The eight-process opening race and the scheduler lock fixture passed.

### Confidential access audit

The existing security audit chain records link issuance, successful openings, attachment downloads and revocation. Each confidential event includes only the internal message ID in its metadata. The opening increment and audit event commit together. Wrong passwords, expired download grants, revocations and replayed one-opening links do not create successful opening events.

`php artisan test --compact --filter='MailCenterConfidentialTest|MailCenterModulesTest|StandaloneEditionTest'` passed 12 tests with 500 assertions. The eight-process SQLite fixture confirmed one successful opening and exactly one audit event. The owner and guest workflow with protected attachment download passed on desktop and Android Chromium over loopback TLS.

### Scheduled link-only notice

Standalone can queue a generic, link-only notice to one explicitly approved address through the existing outbox, with optional local-time scheduling. The confidential subject, body, attachments and one-time code stay out of the outgoing notice. The owner shares the eight-digit code over a separate channel. Opening requires the address, link and code, plus the password if configured. Ten well-formed code submissions are allowed per link across all sessions, and one successful opening consumes the link. This checks possession of the shared credentials, and the owner must verify the recipient on the separate channel. Delivery rechecks module state, expiry, revocation, owner and mailbox permissions, suppression and staging allowlist.

`php artisan test --filter='MailCenter(Confidential|Delivery|Modules)Test'` passed 32 tests and 1,087 assertions. The scheduled notice was accepted by the simulated Gmail API. No real-provider delivery has been exercised for this stage.

### Reader appearance and retention

The owner can choose a private heading and accent color per link. The reader displays them after authorization. The dashboard deletes expired or revoked content on explicit confirmation and allows automatic deletion after 7, 30 or 90 days. Manual deletion is the default. The hourly Standalone task deletes up to 250 eligible rows per run, respecting the policy saved by each record’s owner and preserving active messages. The application-level deletion applies to the active SQLite database. Backup retention and protection still govern historical copies. `php artisan test --filter='MailCenter(Confidential|Modules)Test'` passed 11 tests and 471 assertions.

### Verified recipient and custom reader domains

With a separate Google sign-in application configured, the owner can require the exact Gmail or Google Workspace recipient to sign in before opening the notice. The reader uses a five-minute, session-bound authorization code flow with PKCE and a single-use proof scoped to the message. Successful sign-in still requires an explicit Open action. Existing shared-code notices continue to work. Provider fixtures verify wrong account, state mismatch, callback replay, cross-message proof reuse and successful opening.

Work defines which custom HTTPS reader hostnames are provisioned. The owner registers an approved hostname in Confidential links and proves control with its exact DNS TXT challenge. Verification lasts 30 days and can be renewed. The custom virtual host serves only the reader and attachment routes. Each issued link is bound to its chosen verified hostname. Removing the registration disables its links. Google sign-in currently uses the primary reader domain and its registered callback. Fixture DNS, secure requests and scoped authorization were tested without modifying any real DNS records.
