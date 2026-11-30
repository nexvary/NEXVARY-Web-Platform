# Mail Center Standalone acceptance

The standalone branch starts from draft PR #80 at `e0bfa1da3b65b4a0829724074133a220f79903ae`. [Original 913 criteria](ACCEPTANCE-MATRIX.md) and [V1 Core](V1-ACCEPTANCE-MATRIX.md) continue to apply. Live provider evidence for V1-11 is tracked in [Live acceptance](LIVE-ACCEPTANCE.md). The Montreal staging deployment is reserved for that exercise until Work coordinates a standalone bootstrap.

| ID | Acceptance | Evidence |
| --- | --- | --- |
| SA-01 | Website retains its public and administrative routes. Mail Center registers only its product and shared administration routes. A signed-in owner receives 404 for Website-only endpoints. | Laravel edition test and Website regression suite. |
| SA-02 | Standalone reuses the owner console, login, configured MFA, Users, Sessions, Security, SafeScan, Audit, Languages and Mail Center's contact library. Non-owners cannot access mail data. | Laravel edition test covers shared pages, owner login and one-time MFA recovery, role gates and route absence. |
| SA-03 | Standalone selects its own private SQLite database and host-only session cookie independently of Website connection settings. | Laravel edition test checks the effective connection, including inherited `DB_URL`, and cookie configuration. Host isolation still requires bootstrap verification. |
| SA-04 | Owners can use the standalone console in English LTR and Arabic RTL on desktop and mobile with the existing mail theme controls. | Laravel verifies the locale and page selection. Desktop and mobile browser acceptance pending. |
| SA-05 | The signed Mail Center channel rejects Website manifests, invalid signatures, amended ZIPs, unsafe archive entries and incompatible versions. Website rejects the Mail Center format. | RSA signature, signed schema/inventory, unsafe path, modified archive and cross-edition rejection are covered by PHP tests. |
| SA-06 | The owner installs B from A and rolls back to A through the shared Updates interface with reauthentication, progress and history. Non-owners cannot initiate operations. | Pending. |
| SA-07 | A limited service serializes update operations. It recovers from interruption, migration failure, health failure and insufficient space. Application and scheduler share an operation lock and preserve delivery state. | Pending. |
| SA-08 | Settings displays measured host, Nginx, FPM, SQLite, scheduler, TLS renewal, version, update and backup state with missing data identified. | Pending. |
| SA-09 | A consistent private backup preserves encrypted accounts, drafts, attachments and delivery state. A separate restore with the original key passes integrity and content checks. Retention is enforced. | Pending. |
| SA-10 | Bootstrap and A → B → A pass in an isolated equivalent of the Montreal topology before the Work handoff. A later coordinated server run verifies the actual PHP-FPM container, Nginx, TLS and scheduler. | Pending. |

See the [standalone build and bootstrap runbook](STANDALONE-DEPLOYMENT.md).

## Edition configuration

`NEXVARY_EDITION=website` is the default and uses the existing update channel and database configuration. In a fresh isolated deployment, set `NEXVARY_EDITION=mail-center`, set `NEXVARY_MAIL_DATABASE` to the absolute path of its private SQLite database, and provision a dedicated application key and private storage. The standalone connection ignores inherited `DB_URL` and `DB_DATABASE`. Configure HTTPS, an isolated instance identity and the scheduler as described in [Staging](STAGING.md). Rebuild configuration and route caches for the selected edition. Use a separate deployment directory and cache directory for each edition.

Mail Center lands on its existing statistics dashboard and uses the existing composer and draft list, identity and signature editor, and mailbox-specific folder browser. Archive, Spam and Trash remain mailbox-specific because availability and folder IDs depend on the selected provider.
