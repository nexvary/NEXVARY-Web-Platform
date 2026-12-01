# Mail Center Standalone acceptance

The standalone branch starts from draft PR #80 at `e0bfa1da3b65b4a0829724074133a220f79903ae`. [Original 913 criteria](ACCEPTANCE-MATRIX.md) and [V1 Core](V1-ACCEPTANCE-MATRIX.md) continue to apply. Live provider evidence for V1-11 is tracked in [Live acceptance](LIVE-ACCEPTANCE.md). Montreal now serves the isolated Standalone deployment. Provider acceptance continues on the same dedicated staging hostname.

| ID | Acceptance | Evidence |
| --- | --- | --- |
| SA-01 | Website retains its public and administrative routes. Mail Center registers only its product and shared administration routes. A signed-in owner receives 404 for Website-only endpoints. | Laravel edition test and Website regression suite. |
| SA-02 | Standalone reuses the owner console, login, configured MFA, Users, Sessions, Security, SafeScan, Audit, Languages and Mail Center's contact library. Non-owners cannot access mail data. | Laravel edition test covers shared pages, owner login and one-time MFA recovery, role gates and route absence. |
| SA-03 | Standalone selects its own private SQLite database and host-only session cookie independently of Website connection settings. | Laravel edition test checks the effective connection, including inherited `DB_URL`, and cookie configuration. Host isolation still requires bootstrap verification. |
| SA-04 | Owners can use the standalone console in English LTR and Arabic RTL on desktop and mobile with the existing mail theme controls. | Laravel and desktop English and mobile Arabic Chromium passed in the loopback lab. |
| SA-05 | The signed Mail Center channel rejects Website manifests, invalid signatures, amended ZIPs, unsafe archive entries and incompatible versions. Website rejects the Mail Center format. | RSA signature, signed schema/inventory, unsafe path, modified archive and cross-edition rejection are covered by PHP tests. |
| SA-06 | The owner installs B from A and rolls back to A through the shared Updates interface with reauthentication, progress and history. Non-owners cannot initiate operations. | Laravel authorization and the local browser run passed. Montreal verified install, same-schema rollback and reinstallation from the public Owner panel. [Live update cycle](#montreal-live-owner-update-cycle) |
| SA-07 | A limited service serializes update operations. It recovers from interruption, migration failure, health failure and insufficient space. Application and scheduler share an operation lock and preserve delivery state. | Local disk-space and queue rejection, migration-failure recovery and process-interruption recovery verified. |
| SA-08 | Settings displays measured host, Nginx, FPM, SQLite, scheduler, TLS renewal, version, update and backup state with missing data identified. | The collector returned measured CPU, RAM, disk, uptime and TLS expiry in the lab. Server Management rendered in Arabic on mobile Chromium. Montreal host service readings are recorded below. |
| SA-09 | A consistent private backup preserves encrypted accounts, drafts, attachments and delivery state. A separate restore with the original key passes integrity and content checks. Retention is enforced. | The independent SQLite restore passed. Seven consecutive backup jobs left five snapshots, all mode 0600. |
| SA-10 | Bootstrap and A → B → A pass in an isolated equivalent of the Montreal topology before the Work handoff. A later coordinated server run verifies the actual PHP-FPM container, Nginx, TLS and scheduler. | Initial loopback bootstrap and A → B → A passed. Montreal bootstrap, public HTTPS and the panel cycle passed. TOTP enrollment is still unverified on this instance. [Live update cycle](#montreal-live-owner-update-cycle) |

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
| Montreal handoff | The Montreal evidence below covers Standalone bootstrap, Nginx, certificate and scheduler on the target. V1-11 retains its current status. |

To repeat the browser exercise on a disposable instance, bootstrap A with the [deployment runbook](STANDALONE-DEPLOYMENT.md), serve it on loopback HTTPS, pipe [fixture.php](../../tests/standalone/fixture.php) to PHP in its FPM container, and switch the private channel to B. Run `node tests/standalone/update-browser.mjs` from the checkout. The test uses `https://localhost:18443` by default. Use the [SQLite fixture verifier](../../tests/standalone/verify-data.php) for the active copy and again in a network-disabled container with `NEXVARY_LAB_RESTORE` set to a separate copy of the snapshot. These commands use synthetic credentials and do not exercise live mail providers.

## Montreal deployment evidence (2026-11-30)

| Exercise | Verified result |
| --- | --- |
| Qualified input | Actions run [46506574063](https://github.com/nexvary/NEXVARY-Web-Platform/actions/runs/46506574063) packaged `cf0ad3b8d257450410ad0cb7d64f74139ee13cb1`. The engineering artifact matched GitHub's SHA-256. Both engineering signatures, ZIP hashes and all 8,505 inventory entries per package matched. The engineering key was used only to verify the downloaded fixture. |
| Public cutover | Installed Standalone 2.0.0 from the same source using a permanent RSA-4096 pin. SQLite integrity and the original owner account were verified on a detached copy before cutover. The legacy DB was unchanged since that copy when the legacy runtime stopped. Only the new scheduler runs. Login, HTTPS health and the unchanged renewal timer were verified. |
| Isolation | The updater runs as UID 12001 and FPM as UID 12002, both with group 12000 and read-only container root filesystems. The agent mount is read-only. FPM binds to loopback and has no Docker socket. With the authenticated owner session, the Website content route returned 404. |
| Server Management | The public owner panel rendered measured host status, runtime, SQLite, scheduler, TLS renewal and application version. The host collector and scheduler timer were active. |
| Signed channel | The updater read the HTTPS candidate 2.0.1 using the permanent pin. The HTTPS ZIP matched its published file hash. The owner clicked Check for updates and the panel displayed 2.0.1 and its notes. A synthetic draft with no recipients was saved for later data-preservation verification. |
| Isolated rejection | A separate network-disabled process rejected an unsigned manifest, wrong signature, modified archive, incompatible version, unsafe path, oversized manifest and a signed Website edition. No live release was switched by these exercises. |
| Remaining panel acceptance | This run confirmed discovery. The subsequent panel cycle is recorded below. Concurrency and recovery were exercised in the lab. |

### Follow-up readiness checks

Before starting the panel cycle, the deployed 2.0.0 instance passed SQLite integrity checks. Its existing owner and the synthetic draft were present and the application key matched the pre-cutover backup without exposing the key. HTTPS, PHP-FPM, the updater, certificate renewal timer and the one-minute scheduler remained active. The current Security UI still offered MFA enrollment and the deployed owner row had no confirmed TOTP enrollment. The panel cycle was pending at the time of these checks. There are no linked provider accounts in this instance, so V1-11 retains its previous status.

An encrypted signing-key backup was prepared for restricted SFTP delivery to the owner. Its decrypted public key matched the active pin. Transfer and verification on the owner's computer remain pending. The operating signing key and the publication channel were unchanged.

### Montreal live Owner update cycle

On 2026-11-30 the owner installed 2.0.1 from the public Updates panel. Its history and the updater state both reported success. With identical migration fingerprints between releases, the Owner panel completed **Restore previous release** to 2.0.0, then checked the HTTPS channel again and completed **Install update** to 2.0.1. The final release pointer resolves to 2.0.1 from `cf0ad3b8d257450410ad0cb7d64f74139ee13cb1`. The runtime switch operations were submitted through the browser panel. Shell access was used for independent, read-only verification.

Each observed release passed SQLite integrity, contained the existing owner and synthetic draft, and retained the original application key. The draft body decrypted and matched in the Owner console after the first install, rollback and reinstallation. No mail accounts or delivery rows were present during the cycle. Both protected SQLite snapshots created by the two installs passed integrity checks. Public TLS and health passed, the updater and FPM remained running, the certificate renewal and scheduler timers were active, and the scheduler reported success. The database showed no confirmed TOTP enrollment at the post-install check. This cycle verifies update and rollback operation through the Owner panel. It supplies no live provider or delivered-header evidence.

## Isolated Standalone 2.1 upgrade

On 2026-12-01, the owner-panel harness installed the private engineering build of 2.1.0 at `067d12103dba40c19f22078a45446c25ebcbc070` onto an isolated 2.0.1 rebuild from the deployed source `cf0ad3b8d257450410ad0cb7d64f74139ee13cb1`. Both builds used a disposable lab-only RSA-4096 pin. The official worker, Nginx loopback TLS and PHP 8.4.28 FPM ran with distinct updater and web UIDs. The worker had no network. The lab package hash was `90676b4639314064912190347761a8435f062a1c223ec96ca49ba3355f347226`.

`NEXVARY_LAB_VERSION_A=2.0.1 NEXVARY_LAB_VERSION_B=2.1.0 NEXVARY_LAB_EXPECT_SCHEMA_CHANGE=1 node tests/standalone/update-browser.mjs` exercised owner MFA, discovery, password confirmation, installation, healthy 2.1.0 and the disabled **Restore previous release** action. The new confidential table changed the schema fingerprint from `298074f9…` to `789f38aa…`. The test also verified Arabic mobile navigation. The active database and an independent snapshot copy opened in a network-disabled container both passed `tests/standalone/verify-data.php`, preserving the application key's ability to decrypt the synthetic account, draft and attachment, and preserving accepted and queued delivery states. The production instance and production pin were outside this exercise.

The stable running worker and update protocol match 2.0.1. The scheduler launcher differs. `python3 tests/standalone/scheduler-lock.py` passed against the new launcher. Its out-of-tree rollout requires a separately reviewed Bootstrap Agent operation. This isolated update is engineering evidence. Official release signing and actual provider acceptance remain open.

The expanded engineering build at `73fc584492d5630750f4083212ed1fbf947fd67f` repeated the same browser upgrade against a fresh isolated 2.0.1 install. The ZIP was 25,634,195 bytes with 8,520 verified files. Its SHA-256 was `f51de5e01308e264e1adc9b3f3b81bf48c9c83a844c2c8b42f44c045b34b8f0e`. An independent readback verified the lab signature, the archive CRC and SHA-256, the source and edition, and every signed file digest. The active encrypted account, draft, attachment and accepted/queued delivery records also passed readback.
