# Mail Center Standalone acceptance

The standalone branch starts from draft PR #80 at `e0bfa1da3b65b4a0829724074133a220f79903ae`. [Original 913 criteria](ACCEPTANCE-MATRIX.md) and [V1 Core](V1-ACCEPTANCE-MATRIX.md) continue to apply. Live provider evidence for V1-11 is tracked in [Live acceptance](LIVE-ACCEPTANCE.md). The Montreal staging deployment is reserved for that exercise until Work coordinates a standalone bootstrap.

| ID | Acceptance | Evidence |
| --- | --- | --- |
| SA-01 | Website retains its public and administrative routes. Mail Center registers only its product and shared administration routes. A signed-in owner receives 404 for Website-only endpoints. | Laravel edition test and Website regression suite. |
| SA-02 | Standalone reuses the owner console, login, configured MFA, Users, Sessions, Security, SafeScan, Audit, Languages and Mail Center's contact library. Non-owners cannot access mail data. | Laravel edition test covers shared pages, owner login and one-time MFA recovery, role gates and route absence. |
| SA-03 | Standalone selects its own private SQLite database and host-only session cookie independently of Website connection settings. | Laravel edition test checks the effective connection, including inherited `DB_URL`, and cookie configuration. Host isolation still requires bootstrap verification. |
| SA-04 | Owners can use the standalone console in English LTR and Arabic RTL on desktop and mobile with the existing mail theme controls. | Laravel and desktop English and mobile Arabic Chromium passed in the loopback lab. |
| SA-05 | The signed Mail Center channel rejects Website manifests, invalid signatures, amended ZIPs, unsafe archive entries and incompatible versions. Website rejects the Mail Center format. | RSA signature, signed schema/inventory, unsafe path, modified archive and cross-edition rejection are covered by PHP tests. |
| SA-06 | The owner installs B from A and rolls back to A through the shared Updates interface with reauthentication, progress and history. Non-owners cannot initiate operations. | Laravel authorization and the browser A → B → A run passed locally. |
| SA-07 | A limited service serializes update operations. It recovers from interruption, migration failure, health failure and insufficient space. Application and scheduler share an operation lock and preserve delivery state. | Local disk-space and queue rejection, migration-failure recovery and process-interruption recovery verified. |
| SA-08 | Settings displays measured host, Nginx, FPM, SQLite, scheduler, TLS renewal, version, update and backup state with missing data identified. | The collector returned measured CPU, RAM, disk, uptime and TLS expiry in the lab. Server Management rendered in Arabic on mobile Chromium. Montreal host service readings remain open. |
| SA-09 | A consistent private backup preserves encrypted accounts, drafts, attachments and delivery state. A separate restore with the original key passes integrity and content checks. Retention is enforced. | The independent SQLite restore passed. Seven consecutive backup jobs left five snapshots, all mode 0600. |
| SA-10 | Bootstrap and A → B → A pass in an isolated equivalent of the Montreal topology before the Work handoff. A later coordinated server run verifies the actual PHP-FPM container, Nginx, TLS and scheduler. | Initial loopback bootstrap and A → B → A passed. Coordinated Montreal deployment pending. |

See the [standalone build and bootstrap runbook](STANDALONE-DEPLOYMENT.md).

## Edition configuration

`NEXVARY_EDITION=website` is the default and uses the existing update channel and database configuration. In a fresh isolated deployment, set `NEXVARY_EDITION=mail-center`, set `NEXVARY_MAIL_DATABASE` to the absolute path of its private SQLite database, and provision a dedicated application key and private storage. The standalone connection ignores inherited `DB_URL` and `DB_DATABASE`. Configure HTTPS, an isolated instance identity and the scheduler as described in [Staging](STAGING.md). Rebuild configuration and route caches for the selected edition. Use a separate deployment directory and cache directory for each edition.

Mail Center lands on its existing statistics dashboard and uses the existing composer and draft list, identity and signature editor, and mailbox-specific folder browser. Archive, Spam and Trash remain mailbox-specific because availability and folder IDs depend on the selected provider.

## Engineering evidence

The lab used loopback HTTPS through Nginx, PHP 8.4.28 FPM, a separate UID for the updater, a pinned test signing key, private SQLite, real scheduler invocations and a synthetic mailbox. It had no live provider credentials.

| Exercise | Observed result |
| --- | --- |
| Website regression and stand-alone authorization | 210 Laravel tests passed on PHP 8.4.28. Tests cover owner-only mail and maintenance actions, password confirmation, 2FA, unregistered content routes and both update formats. TypeScript, ESLint, Vite and the 913-criterion validation were run separately. |
| Signed browser update and rollback | Chromium signed in with a one-time MFA recovery code, discovered and installed 2.0.1 from 2.0.0 after password confirmation, confirmed HTTPS health and the synthetic draft, then restored 2.0.0 using the panel. A second two-revision run used different Vite manifests and confirmed automatic reload on both switches. Mobile Chromium checked Arabic RTL and the navigation drawer. |
| SQLite and scheduler | The synthetic mailbox credential, draft body, attachment bytes, past-due accepted delivery and the future queued delivery survived the browser run. An independent network-disabled container restored an SQLite snapshot and decrypted the same fixture with the matching key. The launcher ran before and after the update exercises, with the accepted attempt count staying at one. |
| Migration failure | A signed local-only fixture committed a change to the synthetic delivery row in its first migration and failed in the next. Web requests returned 503 while the database was quiesced. Automatic recovery restored the previous release and the original encrypted fixture and delivery states. |
| Interrupted update | Stopping the updater during the migration left the journal in place and HTTPS health returned 503. A fresh updater process recovered the original SQLite state, returned HTTPS health to 200 and allowed the scheduler to run again. |
| Disk and concurrency | An install in a 128 MiB test filesystem was rejected before staging and left A active. Two submissions with the worker stopped accepted the first item and rejected the second. |
| Montreal handoff | Standalone bootstrap and host-specific scheduler, Nginx and certificate acceptance remain open on the actual server. V1-11 retains its current status. |

To repeat the browser exercise on a disposable instance, bootstrap A with the [deployment runbook](STANDALONE-DEPLOYMENT.md), serve it on loopback HTTPS, pipe [fixture.php](../../tests/standalone/fixture.php) to PHP in its FPM container, and switch the private channel to B. Run `node tests/standalone/update-browser.mjs` from the checkout. The test uses `https://localhost:18443` by default. Use the [SQLite fixture verifier](../../tests/standalone/verify-data.php) for the active copy and again in a network-disabled container with `NEXVARY_LAB_RESTORE` set to a separate copy of the snapshot. These commands use synthetic credentials and do not exercise live mail providers.
