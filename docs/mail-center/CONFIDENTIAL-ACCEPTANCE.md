# Confidential Mail acceptance

| Requirement | Evidence and status |
| --- | --- |
| Encrypt content at rest and store a digest of a random 256-bit token | Verified by `MailCenterConfidentialTest` on SQLite. |
| Start expiry at creation or first confirmed use, apply an absolute 30-day cap and enforce usage limits | Covered by clock-controlled and sequential redemption tests. The conditional write enforces the open limit in the database. Concurrent writers are covered by the eight-process SQLite fixture below. |
| Owner-scoped revocation and Website isolation | Covered by the SQLite confidential-message feature suite. The service defaults to disabled and the migration only runs in Standalone. |
| Secure browser reader and separate recipient confirmation, notification-only delivery, scheduling and compose integration | HTTPS reader and manual issuance from a saved draft are verified. Recipient identification, notifications and scheduling are pending. |
| Password and OTP, recipient binding, protected attachments, audit trail and custom domains | Pending. HTTPS and owner dashboard coverage is recorded below. |
| Browser, cross-browser accessibility, update and rollback | Pending. No release candidate is qualified. |

The broader Mail Center, formatted body and edition regression run passed 100 tests with 2,592 assertions. Pint passed for all changed PHP files.

## Phase II recipient reader

An opt-in Standalone route accepts a token in an explicit HTTPS form submission on the configured host. The issued link format is `/confidential/read#<token>`. The browser removes the fragment before submission. GET and HEAD do not consume an opening. The response prohibits caching, referrers, indexing and images, and renders subject and body as escaped text. The SQLite feature suite verified these controls, wrong-host and HTTP rejection, Arabic directionality and token reuse (8 tests including edition regression, 120 assertions).

Recipient binding, attachment download, OTP, password protection and custom domains remain pending.

The concurrent redemption fixture ran eight independent PHP processes against one SQLite database. Exactly one obtained the content for a one-open token. Run it with `python3 tests/standalone/confidential-race.py` after installing the locked PHP dependencies.

## Owner issuance and revocation

With the confidential feature enabled, an owner can create an expiring text-only link from their own saved draft and copy it from the confidential dashboard. The dashboard shows status, deadline and opening count and accepts owner-scoped revocation. The link is displayed on the first dashboard request from an encrypted flash value. Issuance sends no email. Drafts with attachments are rejected for this path.

The confidential and edition suites passed 9 tests with 170 assertions, including ownership, single disclosure, revocation, an empty delivery queue, and rejection of later reads. The standalone owner-to-guest flow passed on desktop and Android Chromium over loopback TLS. Automatic email notifications, scheduling, rich content, attachments, and retention and extension policies remain open.
