## RC6.4.1 deployed to me.nexvary.com — 2026-12-18

The live version is `1.0.0-rc.6.41`. The previous verifier accepts two numeric RC components. Check version ordering against this installed identifier before choosing the next release number. Keep the three verification cards off both homepages. Keep the separate achievements tree and direct, accurate Arabic and English descriptions. Check page introductions as well as stored summaries for editorial attribution or generation notes. Preserve substantive research topics and accurate membership status.

Production checks passed on all 112 sitemap URLs with zero request failures and zero matches for the expanded wording checks. The earlier narrower check missed an owner attribution in the memberships introduction. All 24 focused page and language checks passed, including the absence of the three tile links, the achievements tree, and the IEEE non-member description. Health returned 200 and unauthenticated control access redirected. The releases directory canonicalized with 301 before returning 404. A direct request for the release ZIP returned 404. Temporary staging files and the maintenance directory were removed, the temporary key was revoked and deleted on both ends, and SSH was confirmed disabled. Corporate homepage returned 200. DNS and corporate files were unchanged.

The installed catalog validated the six signed distribution files against existing trust. An independent 503 maintenance root isolated the personal host. The encrypted off-host backup was decrypted, hash-checked and tested by extracting selected recovery entries. DPAPI recovery depends on the original Windows user profile. Full external disaster recovery was not exercised. The installed updater rehearsed the upgrade and restored RC6.4 before final application. All 17 tables matched expected fingerprints before and after, allowing for the recorded migration. No stock summaries qualified for replacement. Private media, authentication data, environment and trust matched. The public tree check covered 175 entries. Retain the pre-upgrade snapshot and encrypted backup. Interactive owner login, passkeys and SMTP were not retested on production.

---

## RC6.4.1 historical preparation checklist

The pre-upgrade version was RC6.4, as recorded in RC64-QUALIFICATION. Machine version `1.0.0-rc.6.41` is intentionally compatible with RC6.4's existing verifier. Require an immutable original-publisher signed candidate, a verified off-host encrypted backup, isolated 503 gate, successful rehearsal and rollback, exact row-level comparison except for the explicitly listed old summaries, retained snapshot, permissions verification before reopening, public bilingual smoke tests, and cleanup of temporary authorization. Never reseed or replace trust. Use the executable version only in release manifests, update catalog and CLI. Follow the prior verified procedure below as a template, substituting only the reviewed versions and artifact digests.

---

## RC6.3 live deployment and permission checkpoint — 2026-12-18

**Completed on the actual shared cPanel host.** The public personal site serves RC6.3; do not rerun the RC6.2 upgrade procedure. See [HANDOFF](HANDOFF.md) for the completed backup, rehearsal, apply and verification record. The following instructions remain a historical reference and template for a separately authorized future release.

**Mandatory correction for the next upgrade:** a restrictive updater umask left public Apache-readable files at 0600; home returned 200 but rewritten routes initially returned 404. The live repair restored only public directories to 0755 and public files to 0644. Before reopening the personal vhost, verify the exact intended public document root and ownership, inspect for symlinks and sensitive files (including .env) and abort if present. Apply the hosting-appropriate modes only to that verified public tree; do not chmod the private app, releases, backup, trust or other domains. Keep private directories 0700. Check health and multiple rewritten public routes in both languages after root restoration. Restore maintenance and rollback if the checks fail. Do not alter signed distribution bytes. Investigate a separately qualified updater fix in the next release.

---

## RC6.3 release record

Use [the approved offline package and exact staging commands](HANDOFF.md) at signed commit `72fab607a0673db45a3626bf29355e2e8a0bdb47`. The following procedure is for the authorized cPanel operator only. Production was deliberately excluded from this release preparation. The Arabic staging check ran successfully against a restored RC6.2 test installation.

---

## RC6.3 · upgrade of the existing personal installation only

This procedure supersedes historical notes. Deployment is reserved to the account with authorized cPanel access. Use the signed distribution and reviewed digests in the RC6.3 HANDOFF from the feature branch. No build, signing, CI reruns, fresh installation, seed or DNS changes. Keep #86 draft. Never use the example environment on this upgrade.

1. Verify PHP CLI 8.4 and extensions, Python 3.11, MariaDB client and dump, free space and ownership. Confirm the personal vhost points exclusively to `$HOME/nexvary-me-installation/public_html`, mode personal, separate existing DB and account, private Laravel app `nexvary_me`, installed version 1.0.0-rc.6.2. Compare SHA-256 of the **decoded** existing me-trust.pub to `3e58f7436953d53594b7294ecc8b6cb249532eaf96eaab425b7cad3a78bc16d6`. Never replace the pin. Confirm the six downloaded files match the signed commit and independently reviewed digests.
2. Stage the files privately in me-releases, preserving prior releases. Transfer the manifest last. Use the RC6.2 owner's Updates screen to verify the exact eligible version and ZIP digest and request offline installation. The extra rejected .files row on the OLD runtime is harmless only for the confirmed inventory alias. Never delete the inventory. This center checks local files and records a request. There is no automatic GitHub polling or online application.
3. Record the original cPanel document root and personal settings. Temporarily point ONLY me.nexvary.com to a separate static maintenance root. Require cache-busted HTTPS 503 at origin and publicly for health, home and achievements. Parent IP directives were ineffective. Stop personal workers and scheduled writes. Do not set artisan down manually. Preserve the corporate site and its services. Abort on any isolation uncertainty.
4. Before changing application or database, make a full encrypted off-host backup of personal SQL, users, passkeys, content, sessions, private app including .env and storage, public files, media, releases, pin, history and vhost configuration. Verify decryption, hashes and restoration in isolation. Record private baseline digests of authentication records, settings, media and content. Keep older backups and snapshots. Never include secrets in logs.
5. Use a trusted copy of the installed RC6.2 updater and companion verifier outside both swapped directories. Only while the preceding conditions hold, run each step separately. Rehearsal here validates the actual host backup and rollback. It must restore RC6.2 and match the baseline before application.

```bash
set -eu
umask 077
root="$HOME/nexvary-me-installation"
runner=$(mktemp -d "$root/operator.XXXXXXXX")
cp "$root/nexvary_me/me-update.py" "$root/nexvary_me/PersonalRelease.php" "$runner/"
py=/opt/alt/python311/bin/python3.11
"$py" "$runner/me-update.py" "$root" rehearse 1.0.0-rc.6.3 --offline
# Pause here, confirm rollback and recheck the external maintenance gate.
# Only after the owner requested this exact update in the center
"$py" "$runner/me-update.py" "$root" apply requested --offline
```

An operator explicitly authorized to deploy via CLI may use `apply 1.0.0-rc.6.3 --offline` instead of requested when there is no studio request. Never fabricate a request or bypass a mismatch. Record the actual pre-apply snapshot ID privately. The updater migrates the existing DB and rebuilds caches.
6. Verify history, installed constant, migration 2026_12_18_000002_expand_studio, authentication and content preservation, private storage and media. Test both languages on /, /about, /achievements, /memberships, /news, /projects and /publications plus detail pages, studio and health in proven isolation where available. Restore the exact original personal document root, repeat smoke checks publicly, verify private paths are denied, owner sign-in, passkeys, clean inventory listing and corporate availability. Resume personal jobs and remove temporary access, maintenance root and transient copies after success.
7. On failure keep or reinstate 503. Confirm automatic rollback. If needed run `"$py" "$runner/me-update.py" "$root" restore snapshot-REPLACE_WITH_PRE_APPLY_ID --offline` with the recorded identifier. Verify RC6.2 and all baseline digests before reopening. If recovery fails, keep traffic closed and restore the verified encrypted backup under authorized supervision.

---

## Historical checkpoints through RC6.2

## RC6.2 production deployment completed — 2026-12-18

The signed candidate is now live at https://me.nexvary.com/. The exact production deployment, backup verification and rollback references are recorded at the top of AGENTS.md and HANDOFF.md. The existing personal root remains `~/nexvary-me-installation/public_html` on the owner-approved shared cPanel account. Do not repeat RC6.1 installation or RC6.2 signing.

For future upgrades, an independent static maintenance root temporarily selected in cPanel for **only** me.nexvary.com was proven via cache-busted origin and public HTTP 503 before offline changes; restore the original root after verified migration. Parent and inline IP gates did not actually block outside requests, so do not rely on them or claim private-only HTTP review without directly verifying denial from outside. Keep the owner-approved signed offline updater, encrypted backup and recovery checks. Temporary SSH was revoked, the key deleted and SSH disabled after this deployment. Use a newly authorized temporary key for any future operation. The previous historical deployment-pending entry follows.

---

## Signed RC6.2 · deployment pending

[Signed files](https://github.com/nexvary/NEXVARY-Web-Platform/tree/ceb9c24054bc9669b3e29f85b08539b3e300ad85/docs/personal-site/dist) passed [three-engine qualification](https://github.com/nexvary/NEXVARY-Web-Platform/actions/runs/50200331630). The shared cPanel decision and upgrade procedure below take precedence over historical installation notes. The last confirmed live version is RC6.1. See HANDOFF.md for immutable references and known limitations.

## RC6.2 personal upgrade on the existing account

Use the operator session for the existing cPanel account. The personal and corporate sites share a Unix identity. Preserve the personal document root, application key, database grants and existing owner. Older fresh installation instructions below do not apply to this upgrade. Do not run key generation, installation, content seeding, password reset or a corporate release workflow.

1. Confirm the private installation resolves to the personal site at `$HOME/nexvary-me-installation`. Verify the vhost points only to its `public_html`, the application is in personal mode, the installed release is RC6.1 and the DB user is scoped to the existing personal database. Verify the raw 32-byte pin against the independent publisher record. Never overwrite `me-trust.pub` from a download.
2. Obtain the six RC6.2 files from `docs/personal-site/dist` at commit `ceb9c24054bc9669b3e29f85b08539b3e300ad85`. Verify the manifest and ZIP against the independent values in RELEASE-NOTES. Transfer into the private `me-releases` directory without replacing older releases. Confirm that the RC6.1 studio lists the verified upgrade and the same archive SHA-256. Submit the offline request only after review.
3. Suspend public writes, queue workers and schedules for the personal installation. Keep the external traffic gate independent of the two directories the updater swaps. The updater checks for an existing Laravel maintenance marker and manages that marker itself. Never change the parent account or corporate access policy.
4. Before rehearsal, make and verify an encrypted full backup outside both web roots. Include SQL with authentication, sessions, content and settings, the entire personal application including .env and storage, public files, media, trust pin, releases, history and vhost settings. Compare source and decrypted digests on the authorized operator system. The editorial export excludes authentication. Local rollback snapshots alone are not encrypted off-host backups.
5. Verify PHP 8.4 extensions, MariaDB client and dump access, free space, file ownership and PHP CLI paths. Use the trusted offline updater outside the directories being replaced. On this host use `/opt/alt/python311/bin/python3.11`. While workers and traffic are stopped, run `rehearse 1.0.0-rc.6.2 --offline` with the absolute personal installation root as the first argument to the updater. Verify restoration of the prior version, DB, media and login before applying. Run `apply requested --offline` with the same root. Record the snapshot identifier for this exact operation.
6. Check installed version directly from PersonalRelease, the update history, both language directions, projects, publications, tree and dialogs, HTTPS, CSP, admin sign-in, existing passkeys, stored content and media. Reopen only after private checks pass. Repeat public checks and ensure private routes remain protected. If a critical check fails, keep traffic stopped, restore the recorded pre-apply snapshot with `restore snapshot-… --offline`, and repeat checks against RC6.1. Use the independently verified encrypted backup for disaster recovery.


---

## Historical records · earlier checkpoints

## RC6.2 · catalog and release review

Retain the isolated personal vhost under ~/nexvary-me-installation on the existing shared account. Encrypt the preflight database, files, media, .env and pin snapshot outside public_html. Confirm recovery before applying the verified update. Rehearse, then check HTTPS, both languages, owner login and installed version. Roll back using the verified preflight snapshot if any critical check fails. Never deploy a recovered unsigned archive.

## RC6.2 · development checkpoint

Use the existing isolated personal root on shared cPanel. Back up before changes. Upgrade only from RC6.1 after permanent signing, independent verification, update discovery and three-engine signed qualification. Restore the complete snapshot on failure. See HANDOFF.md.

---

# RC6.1 · signed offline qualification complete, separate cPanel required

The immutable RC5 and RC6.1 ZIPs downloaded through Git on the owner device matched their reviewed SHA-256 values (`07fa8239f62bf908a6838252573ee24dc91496edd5e8ebdbb6821f1396a26a08` and `50ba1ee0e6705f708bd717c9acca075548e19ce5c113187b50bbb767e58bc039`) and ZIP CRC checks passed. [Signed offline qualification 50173517930](https://github.com/nexvary/NEXVARY-Web-Platform/actions/runs/50173517930) at workflow commit `ad87b7ad69e5a3439cfbb105b87ccd6e2cc4715d` checked the original packages, publisher, tampered-manifest rejection, exact reviewed scripts and RC6.1 inventory of 8,479 files. All three jobs succeeded: [SQLite](https://github.com/nexvary/NEXVARY-Web-Platform/actions/runs/50173517930/job/154727528769), [MariaDB 11.4.14](https://github.com/nexvary/NEXVARY-Web-Platform/actions/runs/50173517930/job/154727528146) and [MySQL 8.4.13](https://github.com/nexvary/NEXVARY-Web-Platform/actions/runs/50173517930/job/154727528749). Fresh signed installation, injected-failure restoration, offline rehearsal, signed RC5→RC6.1 application and explicit rollback succeeded, with fixture users, passkeys, content, private sample file and app key preserved by the reviewed harness. SQL services were disposable, socket-only, no network; the MySQL fixture had the PROCESS privilege solely for dump metadata. No production credential or signing secret was used. The first test workflow run failed after sparse checkout omitted the pinned PHP verifier; the second passed SQLite/MariaDB but MySQL hit its initialization-daemon socket restart. Both workflow issues were corrected; no runtime or ZIP change. Final run succeeded on each engine.

On 2026-12-18 Cairo time the owner selected the independent cPanel account option, not the shared-account exception. Existing company cPanel contains the empty HTTPS me.nexvary.com vhost, PHP 8.4, MariaDB 11.4.14, and SSH disabled. Keep corporate account and DNS unchanged. Do not enable SSH or create a key in that shared account. Await a separate cPanel account with a private command runner, separate DB and controlled private runtime; obtain its authorized session (not passwords or keys in chat). Stage privately and verify actual host runtime, HTTPS, health, bilingual rendering, auth, site-mode isolation, backup restore, mail and content review. Obtain explicit approval before opening public traffic or changing vhost/DNS. No purchase authorized; no new signing action required. PR #86 remains draft and main unchanged. Aggregate acceptance was not recalculated; last audited matrix is 69/84. Earlier pending-signature/three-engine statements below are historical.

---

# RC6.1 · signed-candidate checkpoint — 2026-12-18

Protected run [50169203552](https://github.com/nexvary/NEXVARY-Web-Platform/actions/runs/50169203552), dispatch `3ca4895989cdcbbed4612f541c69fa4d3ce02f38`, completed both jobs successfully. On 2026-12-18 Cairo time the owner explicitly delegated this signing-only approval; it was entered through the owner's authenticated GitHub session. The detached-signature artifact 17170321010 SHA-256 `bec2990b6d7b4e79a9db572aff8dd713d1a90c7f0e2c215405687e8adf4371cb` was downloaded and independently verified against the permanent Ed25519 pin from the recorded custody ledger (OpenSSL), and a modified manifest was rejected. Reviewed manifest SHA-256 `58a53f99250fbbc6b98d4aa9e249d169817e9c4da134478a2cb117d958858619`. Detached signature SHA-256 `193b22675348215e0558eb9a0b671b1551637d7b8375edcb1153a832857a2670`; committed at `e7262074db84d8e2e0537084705b7d7c5aaf44f2` and fetched back byte-identically. No key replacement or ZIP modification.

Use the detached signature now alongside the unchanged ZIP, manifest, inventory, public information and checksum in dist. Next independently verify the complete downloaded package with the trusted RC6.1 verifier and run all signed database tests below. The account serving nexvary.com also contains the empty me.nexvary.com vhost. No hosting files or settings were changed. Do not upload the archive or private runtime into the public webroot; do not alter the shared account's PHP configuration. Separate hosting account, private command runner, separate DB and explicit live approval remain required. Historical review steps below are preserved for audit, not a request to repeat signing.

---

# RC6.1 · protected qualification

Workflow-only PR #89 has merged. The owner must review [run 50169203552](https://github.com/nexvary/NEXVARY-Web-Platform/actions/runs/50169203552) at dispatch SHA 3ca4895989cdcbbed4612f541c69fa4d3ce02f38 before the signing job runs. Review deployments in this workflow authorizes the detached signature only. Never use it as authority for live deployment.

After success, obtain the single detached signature from artifact `detached-signature-3ca4895989cdcbbed4612f541c69fa4d3ce02f38`. Check the workflow run, head SHA and artifact digest. Place the .sig alongside the existing RC6.1 files. Use the trusted RC6.1 checkout with the reviewed manifest digest `58a53f99250fbbc6b98d4aa9e249d169817e9c4da134478a2cb117d958858619` and source `b4c579984aec3bb1d909bdd83aaac86a594ddcb9` for the checks below. Keep the ZIP unchanged.

---

# Personal release candidate · deployment runbook

No live deployment is authorized. Use an isolated staging account first. This package does not install through a web setup script.

## RC6.1 · 1.0.0-rc.6.1 · isolated candidate

Unsigned until a new protected run delivers and independently verifies a detached signature. Never apply this unsigned candidate to an installation. The RC5 run below authenticates only RC5. Preserve its permanent pin. Do not sign locally. The owner must approve a workflow-only change for the new release pins on both branches before dispatch and review the exact build in personal-release-signing. See AGENTS.md in the source checkout.

For an isolated fresh fixture use the install sequence below. After personal:init, run `php artisan personal:showcase` only where the owner wants the public sample selection. This explicit command publishes three project profiles, three reports with related themes and three self-declared experience entries. Existing keys remain unchanged. Skip it during migration. Review both locales and any existing settings before enabling the showcase on an older database. The default private catalog and existing editorial controls remain in place. Use an isolated database and no live traffic throughout qualification.

Optional GitHub discovery uses public metadata by default. To see restricted choices use a server-side PERSONAL_GITHUB_TOKEN limited to selected Nexvary repository metadata, then rebuild configuration cache. Protect cached configuration like .env. Never enter a token in the studio. Import in Projects, review the draft, add each translation, verify all images and links, then select visibility, order and homepage placement. Restricted records require manual public copy. Re-selecting the repository reopens the existing record.

### Independent signature verification

The RC5 dashboard and bundled CLI do not accept the patch suffix. Use the trusted RC6.1 source checkout and the separately authenticated fingerprint recorded below. Before extracting or applying an approved release, check the independent OpenSSL result, compare the inventory with the reviewed source, then run the PHP verifier below. Stop on any missing or mismatched file. The protected workflow emits a detached signature only. The reviewed ZIP must remain byte-identical.

```sh
python3 scripts/verify-personal-signature.py /absolute/ROOT/me-releases 1.0.0-rc.6.1 REVIEWED_MANIFEST_SHA256
```

Repeat clean installation on disposable SQLite, MariaDB and MySQL instances. On separate empty databases run `bash tests/personal/upgrade.sh RC5_ZIP SIGNED_DIST REVIEWED_MANIFEST_SHA256`. Keep all RC5 siblings beside the ZIP. For each SQL server use a private socket, disposable local user and database name beginning rc61_upgrade. Set DB_CONNECTION, DB_SOCKET, DB_USERNAME and DB_DATABASE for that server. Never point the harness at an existing tenant. The test refuses unsigned inputs.

## Historical RC5 signed candidate — production hold

The exact successor candidate has been signed in protected run 50098888876 and separately verified with OpenSSL. Exact signed isolated installation, upgrade and rollback are still pending. **Do not install it on a live host, change the trust anchor, or run an upgrade without a valid publisher signature.** Only disposable offline testing is authorized. The following hosting instructions are for an approved, signed release. RC4 remains the historical baseline for an isolated trust-transition rehearsal; RC5 is not approved for live use.

## Trust transition hold

The owner authorized a permanent successor for new pre-launch installations. Provision only on the designated isolated system after confirming custody and an owner-controlled encrypted vault. The authorized permanent successor was provisioned on the owner's isolated local system on 2026-12-17; encrypted recovery and a fresh challenge signature passed. Independently authenticate the raw public-key SHA-256 `3e58f7436953d53594b7294ecc8b6cb249532eaf96eaab425b7cad3a78bc16d6` (vault reference `ME-ED25519-20261217-01`) with the owner before installing a new pin. The two historical RC4 identities remain valid only for their respective archived releases. No automated pin replacement is permitted. If an installation or relying user is found, stop. The following procedure applies only to an authorized isolated rehearsal after clearance.

1. Verify the original RC4 installation against its independent pin. Back up the entire installation and preserve the old pin separately under operator control. Test rejection of a successor under the unchanged pin.
2. Authenticate the new fingerprint independently with the owner and custodian after encrypted recovery testing. Only the offline operator may install a separately authenticated, write-protected pin outside web-writable paths. Never copy a pin from an update.
3. Review signer, manifest and workflow pins together. Build from the exact reviewed source. This runbook becomes INSTALL.md during packaging, so rebuilding from a later checkout changes the candidate and requires fresh qualification. Never overwrite fedfc93.
4. Verify clean install, forged signature, altered ZIP, unauthorized key changes, upgrade, failure recovery and explicit rollback. Restore the prior pin separately alongside the corresponding snapshot and recheck data and identity. No live transition is authorized.

### Before requesting a signature

The owner subsequently created and verified environment `personal-release-signing` (ID 31170702768). Its exact feature branch policy, required owner reviewer and disabled admin bypass must remain in force. Sole-owner requester and self-review are explicitly authorized exceptions; no independent human reviewer is claimed. Only `nexvary` may dispatch. Check both workflow blobs, exact manifest, candidate/source and signer digest at dispatch, then review evidence before approval. Keep the signing seed environment-only; do not use a repository secret or disclose it.

In the approved isolated signer, restore the encrypted backup under the recorded owner custody exception (dual control when available) and sign a fresh challenge. Verify the challenge against the independently authenticated pin. Record only the approved non-secret reference, date, public fingerprint and outcome. A different pin invalidates the existing manifest for signing. Preserve the original candidate and all RC4 releases.

## Build and verify

Use Linux with PHP 8.3+ (tested locally with 8.4), Composer 2, Node 24, zip, git, Python 3, PHP extensions mbstring, fileinfo, PDO MySQL, OpenSSL, XML, cURL, ZIP and GD. Use a clean checkout of this branch. Run `npm ci && npm run build && bash scripts/build-personal.sh`. Verify with `sha256sum -c NEXVARY-ME-1.0.0-rc.6.zip.sha256`. The script stages only tracked runtime sources, compiled assets and production dependencies. Its temporary stage contains another copy of the runtime.

## cPanel

Use a separate account and database user with access only to a new personal database. Extract outside every public root. Set only the personal vhost document root to the extracted public_html directory, with nexvary_me as its sibling. Never combine this public_html with the corporate account. Require HTTPS. Deny alternate hostnames. Use PHP-FPM and enable Apache rewrite. Ensure only the personal PHP user can write storage and bootstrap/cache, no world-writable paths. PHP CLI must match the web version.

Inside nexvary_me, copy .env.personal.example to .env (permissions 0600), set a fresh DB name, user and password, confirm APP_URL and personal mode. Mail is disabled by default. Configure a separate SMTP identity before enabling replies. Never reuse any other application's secrets. On an approved new installation only run

```sh
php artisan key:generate --force
php artisan migrate --force
php artisan personal:init
php artisan personal:owner
php artisan config:cache
php artisan view:cache
```

Visit /health and check mode=personal, /?lang=en, /?lang=ar, /secure-access/login and /secure-control. Check /portfolio/bahrain redirects guests and /api/deployments/publish is absent. Validate CSP, host-only session cookie, mailbox, DNS and TLS independently before opening traffic. A fresh installation requires shell access or an equivalent private command runner.

## Debian with Nginx

Use a dedicated Unix user, a dedicated FPM pool and a separate directory such as /srv/me/current. Extract the same archive. Use the commands above. Configure the HTTPS vhost with its own certificate and the following locations. Substitute the actual pool socket. Keep the default vhost closed.

```nginx
server_name me.nexvary.com;
root /srv/me/current/public_html;
index index.php;
client_max_body_size 22m;
location / { try_files $uri $uri/ /index.php?$query_string; }
location = /index.php {
    include fastcgi_params;
    fastcgi_param SCRIPT_FILENAME $realpath_root/index.php;
    fastcgi_param HTTPS on;
    fastcgi_pass unix:/run/php/me.sock;
}
location ~ \.php { return 404; }
location ~ /\. { deny all; }
```

## Backup, updates and rollback

Daily and before upgrades, capture an encrypted full MySQL dump in a consistent transaction, private storage, release hash and separately escrowed .env. Store outside the web root on a different account. Test restoration on an isolated host. For small libraries, `php artisan personal:backup` additionally writes an authenticated encrypted snapshot to storage/app/private/archives. Restore that file with the same personal APP_KEY into a fresh migrated instance **before** personal:init using `php artisan personal:restore archives/<name>.enc`. It restores content, revisions, contacts and media only. It holds media in memory. Use full backups for large libraries, users, passkeys and audit records.

Reconcile upstream commits in a separate review branch. Run both suites. Build a new release in a sibling directory, preserve the existing personal environment, key and private storage, test migrations on a restored copy, then use maintenance mode and an atomic release switch after approval. Do not run key:generate or personal:init on updates. Rebuild config and view caches, restart the dedicated pool and repeat health checks. For rollback, restore the matching previous code, database and media snapshot together before reopening traffic. Never run migrate:fresh on an existing installation.

Owner recovery from a trusted shell uses `php artisan personal:recover owner@example.org` with a hidden password prompt. It revokes database sessions and remember tokens and preserves MFA. Keep recovery codes offline.

## Review and portfolio export

The production app requires an exact HTTPS origin matching APP_URL even for dynamic health checks. Pass HTTPS from the trusted vhost to PHP. Never trust client-supplied forwarded headers. After installation review private profile identifiers, translations, verification evidence and image rights. Run `php artisan help personal:research-drafts` to review optional import syntax. Check each DOI and author before publication.

For automated bilingual A4 export, use the source checkout on a trusted workstation with Node and Playwright Chromium installed. Select published entries in the private portfolio editor first. Run `node scripts/export-personal.cjs bahrain` after an authorized deployment. Complete login and MFA in the browser. The script saves en.pdf and ar.pdf under a new private subdirectory of artifacts. Review every link and page before sharing. The separate --local-test option is restricted to a disposable localhost fixture. Never supply production credentials to that fixture.

## RC5 to RC6.1 maintenance after independent signing and approval

Keep PHP 8.3+ with sodium, Python 3.11+ on Linux, disk capacity for several copies of the installation, and a dedicated database. MySQL-compatible databases need the matching dump and client tools with local socket access or protected transport. SQLite requires an absolute database path with all writers stopped. The updater assumes the split installation above with real directories, no symlinks or shared mounts, and unchanged credentials. Keep its snapshots on encrypted private storage. Take a separate off-host backup first. They contain .env, keys, private media and accounts.

The build creates an unsigned ZIP, SHA-256, file inventory, JSON manifest and a copy of the permanent successor public key. Only the separately approved workflow may create the detached signature. Preserve the preinstalled me-trust.pub. The original RC4 pin applies only to historical verification and isolated rehearsals. For a new installation, obtain the successor fingerprint `3e58f7436953d53594b7294ecc8b6cb249532eaf96eaab425b7cad3a78bc16d6` and public key independently from the owner, verify SHA-256 over the decoded 32 bytes and install the pin offline. Stop if the authenticated fingerprint is unavailable. Never trust an accompanying key. Reject unsigned releases. Before extracting a signed release, stage the files and use the reviewed RC6.1 verifier from a separate trusted checkout.

```sh
php -r 'require "app/Support/PersonalRelease.php"; App\Support\PersonalRelease::verify($argv[1],"1.0.0-rc.6.1","1.0.0-rc.5");' /absolute/ROOT
python3 scripts/personal-manifest.py /absolute/ROOT/me-releases REVIEWED_FULL_SOURCE_SHA --verify
```

The manifest command also requires the informational .pub and .zip.sha256 files. Only the separate pin authorizes verification. Make the pin, installation tools, staged files, logs and backups inaccessible for modification by the web user. The web process requires read access to the pin and staged releases, and write access to application storage and cache only.

Place the matching .zip, .sig, .json, .files.json, .pub and .zip.sha256 files in ROOT/me-releases. Use the trusted scripts/me-update.py and app/Support/PersonalRelease.php from this source checkout, or their copies under nexvary_me from an independently verified extraction. RC5 rejects the additional numeric component of RC6.1. Use the separately reviewed RC6.1 CLI outside the installation. Keep the permanent trust pin. Run the independently reviewed RC6.1 CLI, which checks the inventory before switching. Verify the dedicated ROOT, stop all web traffic, scheduled commands and queue workers and run from the trusted checkout with the installation's PHP on PATH. Do not use deployment credentials from other sites.

```sh
python3 scripts/me-update.py /absolute/ROOT rehearse 1.0.0-rc.6.1 --offline
python3 scripts/me-update.py /absolute/ROOT apply 1.0.0-rc.6.1 --offline
```

The tool locks maintenance, checks the signed compatibility list, rejects downgrades and unsafe paths, snapshots code, environment, storage and database, switches directories, migrates and rebuilds caches. It rolls back on a caught failure. A rehearsal also restores after success. The maintenance account must retain original file permissions and set application ownership for the PHP pool before reopening. Verify health, login, media, both languages and database integrity in isolation. Never expose backup directories. Record the snapshot name printed by the tool.

For an explicit rollback while offline use `python3 scripts/me-update.py /absolute/ROOT restore snapshot-XXXXXXXX --offline` with the exact recorded name. This first snapshots the present installation and replaces data with the selected point in time. Restoring after new writes requires reconciliation. A process kill, disk failure or missing application tree may require manual recovery from the independent copy. This procedure is designed for Laravel tables on a dedicated schema without custom database routines.

After upgrading, RC6.1 owners can request a verified newer release from the Updates panel after password confirmation. A trusted operator reviews the request and runs the same apply command with `requested` as the target. The operator must confirm maintenance mode separately. No web request can execute an uploaded package. Accepted and failed operations are logged in ROOT/me-history.jsonl.
