# Confidential Mail acceptance

| Requirement | Evidence and status |
| --- | --- |
| Encrypt content at rest and store a digest of a random 256-bit token | Verified by `MailCenterConfidentialTest` on SQLite. |
| Start expiry at creation or first confirmed use, apply an absolute 30-day cap and enforce usage limits | Covered by clock-controlled and sequential redemption tests. The conditional write enforces the open limit in the database. Concurrent writers still need a dedicated fixture. |
| Owner-scoped revocation and Website isolation | Covered by the SQLite confidential-message feature suite. The service defaults to disabled and the migration only runs in Standalone. |
| Secure browser reader and separate recipient confirmation, notification-only delivery, scheduling and compose integration | Pending. The service currently has no HTTP route or delivery entry point. |
| Password and OTP, recipient binding, protected attachments, audit trail, custom domains, HTTPS validation and dashboard | Pending. |
| Browser, cross-browser accessibility, update and rollback | Pending. No release candidate is qualified. |

The broader Mail Center, formatted body and edition regression run passed 100 tests with 2,592 assertions. Pint passed for all changed PHP files.
