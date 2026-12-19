# Personal RC6.42 qualification

**Hold production.** The [reviewed candidate](https://github.com/nexvary/NEXVARY-Web-Platform/commit/f68a09520085cfe00b1562889ba47242af66c5aa) and [protected signing run](https://github.com/nexvary/NEXVARY-Web-Platform/actions/runs/50529205606) remain unchanged. See phaseV in BACKUP-ACCEPTANCE.json for digests and prior candidate history. The owner has a private copy of artifact 17326605750 and its detached signature. Do not add the signature to dist or publish a channel without approval.

## Shared hosting revision, 2026-12-19

**QA-04 remains blocked.** Follow [current hosting decisions](NAMECHEAP-SHARED-HOSTING.md) and [test evidence](QA04-ACCEPTANCE-REPORT.md). Keep me-host-policy.py beside the external gate. The revised reserve includes both trees, expanded payload, archive and dump overhead. The earlier numeric-only and PHP-FPM assumptions below document the original baseline. Neither a missing ceiling nor a selector default is a pass. No operator evidence service is known to exist on the reviewed account.

## External controls

Run the reviewed repository tools outside the signed installation. Only the personal public_html may be the document root. Use the dedicated non-root owner, a canonical absolute installation root, umask 077 and Python 3.11+. Keep releases, backups, history, keys, the application and test data outside every web root. Stop writers and isolate traffic before any repair or switch. Never allow untrusted local writers during these steps.

1. After extraction check ownership and real paths. The private application and storage directories should be 0700 and .env and the backup key 0600. Some extractors restore archive modes despite the umask. Tighten only those verified private paths if needed. Give Apache traversal of the installation parent without directory listing, for example 0711 on a dedicated parent.
2. Run the public inventory check below after install, upgrade and restore with the matching version and signed inventory. The default only checks. For a mode mismatch use the same command with `--apply-offline` under maintenance and repeat the read-only check. The repair touches only the pinned public files and directories. Unknown media, symlinks, extra files, hard links, unsafe ownership or modified contents require separate review. Do not remove them to pass the gate.
3. Before any update run the second command on the target as the account owner. It reads the local personal database using a read-only transaction and checks CLI extensions, MySQL tools, private paths, filesystem availability, PHP-FPM mapping and account quotas. It requires an existing private backup vault. Keep the inventory and tools outside the live tree.

```sh
python3 scripts/me-public-modes.py "$ROOT" "$VERSION" "$INVENTORY"
python3 scripts/me-host-gate.py "$ROOT" "$RC641_INVENTORY" "$PERSONAL_DB"
```

### Namecheap and CloudLinux, historical gate at f6a38d3

Use `/opt/alt/python311/bin/python3.11 -IB` in place of `python3` on this host. The default interpreter may be too old. Run the reviewed external scripts from a private location. Keep the approved database identifier independent of the running configuration.

* The gate checks the fixed system paths `/bin/uapi` and `/usr/local/cpanel/bin/uapi` for root ownership and unsafe permissions. It can switch clients for a missing or nonfunctional launcher. An API denial or malformed reply does not authorize trying a different client.
* LangPHP must identify a single matching virtual host. Only the explicit missing MultiPHP feature response permits a DomainInfo lookup. This still needs the exact server name, canonical public directory, `phpversion=ea-php84` and `php_fpm=1`. A selector default, PHP CLI version or successful HTTP response cannot establish those fields. If absent, keep the hold and request authoritative per-domain runtime evidence from the provider.
* StatsBar needs an exact byte quota and a file count limit. For a formatted `unlimited` disk or an absent file counter, Quota/get_local_quota_info must supply the corresponding numeric pair (`bytes_used` and `byte_limit`, or `inodes_used` and `inode_limit`). Zero, unlimited, ambiguous or inadequate capacity blocks. Filesystem availability is checked independently. No manual override.

#### QA-04 account check on 2026-12-19

The operator ran the account functions from `701d84bc965bdac03479e7809e546072f90d4480` in memory using Python 3.11 and the previously measured reserve. The external check returned **BLOCKED** (exit 1). The system UAPI client at `/bin/uapi` worked. Local quota supplied sufficient numeric inode capacity. StatsBar reported unlimited disk and the local byte limit was null. LangPHP reported a missing MultiPHP feature and the domain response omitted the PHP version and FPM fields.

The account check did not run the complete deployment gate or exercise an update. No key was created. The operator ended the session and verified SSH disabled after reload. Keep QA-04 open. Obtain an authoritative, machine-readable account byte bound and domain-specific PHP/FPM mapping before repeating the full read-only gate. Do not infer an account guarantee from shared filesystem space.

The local safety allowance is six times the application plus database size and 512 MiB, and six times the application entry count plus 20,000. This is a conservative estimate. Confirm dump, retention and recovery space separately. A live read-only pass cannot prove write access, database restore privileges, FPM extension parity, web routing after the switch or recovery under load.

Only after explicit production approval, an independently verified off-host backup, maintenance isolation and an authenticated owner request, use the host gate with `--apply-requested-offline` to repeat checks immediately before delegating to the repository updater. The signed ZIP's embedded CLI does not include this external gate. Do not invoke the raw updater as a substitute. A failed postcheck keeps traffic offline.

## Rollback to RC6.41

The original RC6.41 Blade view passes the structured retention target to htmlspecialchars. After an otherwise successful restore this returned HTTP 500 on the authenticated panel. Before reopening a restored 6.41 installation run the following while offline, after any interrupted operation has been resolved.

```sh
python3 scripts/me-restore-history.py "$ROOT" --offline
```

This locks the vault, preserves the byte-identical private JSONL log by SHA-256 and replaces only structured retention targets with a byte string while retaining full metadata under retention. Verify the archive digest and rerun the RC6.41 public check. Verify authenticated panel access, health, rewritten routes and denial of private paths before routing traffic back. The fix is external and must be applied again after a future restore with new structured entries.

## Evidence from isolated tests

- PHP 8.4.29, Apache 2.4 with separate PHP-FPM pool owner. Restricted clean RC6.42 extraction required 175 public mode corrections. Home, health, Arabic home, research and JavaScript returned 200, .env 403 and guest control 302.
- Chromium logged in to RC6.41 using an ephemeral owner and clicked the password-confirmed update request. All application requests were relayed to network-isolated Docker. The offline operator applied the exact requested digest. The same browser session saw RC6.42 and then RC6.41 after rollback and history conversion. Automatic unattended installation is intentionally absent.
- Users, content blocks, revisions, migrations, .env, private test media and publisher trust had identical combined fingerprints before, after and on restore. Public probes returned 403 for .env and 404 for the private app environment, backup path, backup key and release ZIP on both versions.
- The live public health endpoint returned HTTP 200 and personal mode. Subsequent read-only cPanel observations are summarized above. Functionality was exercised only in Docker. No staging environment is required.
- Run the three Python regressions under tests/personal named public-modes.py, restore-history.py and host-gate.py as an unprivileged account. The host tests simulate cPanel responses. The separate MariaDB check passed with a matching database and refused a different name and a conflicting cached socket.
