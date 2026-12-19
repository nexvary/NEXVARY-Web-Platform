# NEXVARY Backup Manager · development preview 0.1

Production hold. Corporate integration [#95](https://github.com/nexvary/NEXVARY-Web-Platform/pull/95) and personal integration [#94](https://github.com/nexvary/NEXVARY-Web-Platform/pull/94) have separate bases. Install neither draft on live hosting. No changes to release signing.

## Private storage and keys

Use PHP 8.4 CLI with libzip AES-256, hash and JSON support. Require writable canonical private storage outside every web root, a single installation owner and no links. The main site uses storage/app/updates/vault-v1 with its own install.lock in the updates directory. Keep APP_KEY escrowed offline before upgrading. Rotating it without a migration makes archives and registry unreadable. The personal installation uses ROOT/me-backups/vault-v1, its existing .lock and a separate ROOT/me-backup.key, a private file of at least 32 random bytes with mode 0600. Provision it outside the archive and the app from an independent secret store. Never reuse signing keys. The personal runner needs Python 3.11+, PHP on PATH and SQLite or the appropriate MySQL client and dump utilities. Preserve the repository layout of scripts/me-update.py, scripts/me-vault.php, app/Support/{BackupManager,BackupPolicy,StorageHealthMonitor,PersonalRelease}.php in a trusted runner outside both replaceable roots.

ZIP entries are AES encrypted. Filenames and sizes remain visible. Registry HMAC and ZIP SHA-256 bind private recovery metadata. A download alone lacks its recovery index and key. Never share application or backup secrets in tickets. Archive private files and the registry together for independent recovery, with keys held separately.

## Corporate operator

Use the existing authenticated Updates page as owner. History is loaded from the registry and health from the scheduler cache. The signed download expires in five minutes. Refresh history to renew it. Existing rollback applies one delta at a time. Every release must have migrations disabled. There is no database snapshot in this path. Back up databases and media independently before an authorized deployment.

Available console commands in the corporate branch

    php artisan nexvary:backup-list
    php artisan nexvary:backup-verify
    php artisan nexvary:backup-discover
    php artisan nexvary:storage-health
    php artisan nexvary:backup-cleanup --dry-run
    php artisan nexvary:backup-cleanup

Use the application scheduler once per minute in cPanel on a disposable clone first. Substitute the actual application and CLI locations. Check the app timezone. Health runs hourly, verification at 01:15 and cleanup at 03:15.

    * * * * * cd /absolute/app && /absolute/php artisan schedule:run

BACKUP_KEEP defaults to 2 and BACKUP_HISTORY to 0 through 3. Corporate settings include BACKUP_WARNING, BACKUP_AUTO, BACKUP_CRITICAL, BACKUP_LIMIT, BACKUP_ACCOUNT_LIMIT, BACKUP_GB. The auto threshold currently emits a warning. Cleanup runs post-update and daily. Set BACKUP_CPANEL_UAPI only to an approved canonical local executable for the installation account. StatsBar get_stats is read-only. Unsupported units are ignored. Optional BACKUP_ACCOUNT_INODES and BACKUP_ACCOUNT_BYTES are manual values and can go stale. Directory counts cover only updates and do not represent hosting account quotas. Verify both current quotas externally before a real rollout. BACKUP_ALERT_EMAIL is opt-in. Keep it empty in tests. Use a fake mail transport for integration QA.

## Personal operator

Use a dedicated isolated root. Stop traffic, workers and database writers before any offline operation. Never pass --offline on a running site. Use the existing signed release verifier.

    python3 scripts/me-update.py ROOT discover --offline
    python3 scripts/me-update.py ROOT list --offline
    python3 scripts/me-update.py ROOT backup --offline
    python3 scripts/me-update.py ROOT verify ID --offline
    python3 scripts/me-update.py ROOT protect ID --offline
    python3 scripts/me-update.py ROOT preview --offline
    python3 scripts/me-update.py ROOT cleanup --offline

An unresolved operation marker blocks subsequent mutations in the update path. Consult BACKUP-RECOVERY-RUNBOOK.md before proceeding. Confirm the separate key and exact protected signing trust are available. Do not run unattended personal updates or rehearsal on a live account.
### Isolated test procedure

Use PHP 8.4 CLI with zip and PHP assertions enabled. Create a new empty private directory for each PHP invocation. The argument must always point to disposable test storage. Fixtures deliberately corrupt and replace test files. No Laravel boot or mail transport is required.

    php -d zend.assertions=1 tests/backup-vault.php "$(mktemp -d)"
    php -d zend.assertions=1 tests/backup-safety.php "$(mktemp -d)"

Corporate integration branch only

    php -d zend.assertions=1 tests/backup-install.php "$(mktemp -d)"

Personal branch only

    python3 tests/backup-personal.py

Personal QA uses real offline switch logic, PHP archive bridge and SQLite. A temporary PHP application stub stands in for Laravel commands, application probes and signature acceptance. No signing keys are generated. Corporate QA uses synthetic update ZIPs and a callback health probe. UI evidence in #95 is a standalone render of the component against locally generated registry data. The Inertia transport is stubbed. Browser checks covered direction, row presence and horizontal overflow in 12 layouts at widths 390, 768 and 1120 in both languages and color schemes. No claim of authenticated browser E2E.
