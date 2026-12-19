## Phase V operational prerequisites

Configure Laravel LOG_CHANNEL=daily and LOG_DAILY_DAYS=14 for the isolated site or equivalent host rotation. The single-file default has no rotation. Verify the active driver after configuration caching. Keep old logs outside automatic cleanup and inspect the alert destination. In a disposable test 25 historical daily fixture files and 100 warnings yielded 14 files. Never apply this drill to real logs. The current operation remains in its own authenticated journal. Review BACKUP-RETENTION-POLICY.md before retrying.

# NEXVARY Backup Manager · isolated qualification

Production hold. Corporate integration [#95](https://github.com/nexvary/NEXVARY-Web-Platform/pull/95) and personal integration [#94](https://github.com/nexvary/NEXVARY-Web-Platform/pull/94) have separate bases. Install neither draft on live hosting. No changes to release signing.

## Private storage and keys

Use PHP 8.4 CLI with libzip AES-256, hash and JSON support. Require writable canonical private storage outside every web root, a single installation owner and no links. The main site uses storage/app/updates/vault-v1 with its own install.lock in the updates directory. Keep APP_KEY escrowed offline before upgrading. Rotating it without a migration makes archives and registry unreadable. The personal installation uses ROOT/me-backups/vault-v1, its existing .lock and a separate ROOT/me-backup.key, a private file of at least 32 random bytes with mode 0600. Provision it outside the archive and the app from an independent secret store. Never reuse signing keys. The personal runner needs Python 3.11+, PHP on PATH and SQLite or the appropriate MySQL client and dump utilities. Preserve the repository layout of scripts/me-update.py, scripts/me-vault.php, app/Support/{BackupManager,BackupPolicy,StorageHealthMonitor,PersonalRelease}.php in a trusted runner outside both replaceable roots.

ZIP entries are AES encrypted. Filenames and sizes remain visible. Registry HMAC and ZIP SHA-256 bind private recovery metadata. A download alone lacks its recovery index and key. Never share application or backup secrets in tickets. Archive private files and the registry together for independent recovery, with keys held separately.

## Corporate operator

Use the existing authenticated Updates page as owner. History is loaded from the registry and health from the scheduler cache. The signed download expires in five minutes. Refresh history to renew it. Existing rollback applies one delta at a time. Every release must have migrations disabled. Deltas contain no database. With BACKUP_KEY_FILE configured the release updater also requests a verified full snapshot before installation. Back up databases and media independently before an authorized deployment.

Available console commands in the corporate branch

    php artisan nexvary:backup-list
    php artisan nexvary:backup-verify
    php artisan nexvary:backup-discover
    php artisan nexvary:storage-health
    php artisan nexvary:backup-cleanup --dry-run
    php artisan nexvary:backup-cleanup

Use the application scheduler once per minute in cPanel on a disposable clone first. Substitute the actual application and CLI locations. Check the app timezone. Health runs hourly, verification at 01:15 and cleanup at 03:15.

    * * * * * cd /absolute/app && /absolute/php artisan schedule:run

BACKUP_KEEP defaults to 2 and BACKUP_HISTORY to 0 through 3. Corporate settings include BACKUP_WARNING, BACKUP_AUTO, BACKUP_CRITICAL, BACKUP_LIMIT, BACKUP_ACCOUNT_LIMIT, BACKUP_GB. The auto threshold currently emits a warning. Cleanup runs post-update and daily. Set BACKUP_CPANEL_UAPI only to an approved canonical local executable for the installation account. StatsBar get_stats is read-only. Unsupported units are ignored. Optional BACKUP_ACCOUNT_INODES and BACKUP_ACCOUNT_BYTES are manual values and can go stale. These legacy directory counts cover only updates and do not represent hosting account quotas. Verify both current quotas externally before a real rollout. BACKUP_ALERT_EMAIL is opt-in. Keep it empty in tests. Use a fake mail transport for integration QA.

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

Use PHP 8.4 CLI with zip and PHP assertions enabled. Create a new empty private directory for each PHP invocation. The argument must always point to disposable test storage. Fixtures deliberately corrupt and replace test files. These reduced fixtures need no mail transport. The full cycle and SQL integration tests below require Laravel.

    php -d zend.assertions=1 tests/backup-vault.php "$(mktemp -d)"
    php -d zend.assertions=1 tests/backup-safety.php "$(mktemp -d)"

Corporate integration branch only

    php -d zend.assertions=1 tests/backup-install.php "$(mktemp -d)"

Personal branch only

    python3 tests/backup-personal.py


## Full vault on either clone

Use independent local Laravel installs, databases, cache prefixes, app keys, session domains and a separate BACKUP_KEY_FILE per site. Provision 32–4096 random bytes at an absolute canonical file path with mode 0600 outside application, web, update and vault roots. Escrow a second copy offline. Do not reuse APP_KEY, the runner key or signing material. Create private directories as the runtime owner with mode 0700. Set NEXVARY_PUBLIC_ROOT to the actual public directory. The full vault is storage/app/backup-manager for corporate and ROOT/me-backups/full for personal. Only public assets belong under the web root. Block public serving of storage and staging. Links are rejected, so validate the actual uploads layout before relying on backup. Freeze writes on a disposable clone for a consistent file and DB point. Ensure extra space for inputs, trial, archive, rollback and a second DB.

SQLite uses VACUUM INTO. MySQL and MariaDB require InnoDB, matching CLI client and dump tools, private local credentials and a separate Laravel connection named by BACKUP_DRILL_CONNECTION. Configure it for an empty nexvary_drill_… schema on an isolated compatible server with no access to live databases or external effects. Match the exact server version and driver. Use least privileges for schema, routine and event export. Provision a fresh empty target for each run. The system refuses a used target and never drops it. Keep daily creation off without a reliable isolation and recycling service. Remote TLS configuration and restricted cPanel process support are unqualified.

Visit the configured admin prefix plus /backups as a verified owner. Review config/backup.php abilities and thresholds. Reconfirm the password before changes or download. The UI queues creation, shows signed downloads and stages recovery. For an isolated test run use the CLI from the application directory.

    php artisan nexvary:backup list
    php artisan nexvary:backup create
    php artisan nexvary:backup verify ID
    php artisan nexvary:backup pin ID
    php artisan nexvary:backup unpin ID
    php artisan nexvary:backup cleanup --dry-run
    php artisan nexvary:backup-health
    php artisan schedule:list

The same minute cron runs tick every five minutes, measures at minute 12 and evaluates cleanup at 04:17 application time. Daily creation is opt-in and deduplicated by UTC day. Use a persistent isolated cache for locks and alert suppression. Health data covers the full directory, with legacy discovery and separate optional account limits. Unknown quotas are not free capacity. BACKUP_DISK_QUOTA_BYTES is the account limit in bytes. Review 70/80/90/95 percent thresholds. Alerts are best effort with one-hour suppression per event. A stopped scheduler cannot notify on its own. Monitor its heartbeat externally. Never enable a real recipient in tests.

Run APP_ENV=testing php -d zend.assertions=1 tests/backup-cycle.php with a fresh private empty directory argument. The cycle includes a tar round trip and needs the tar executable. Repeat with tests/backup-faults.php as non-root with pcntl and posix, then tests/backup-inodes.php with another empty directory. For tests/backup-database.php supply driver, absolute disposable socket, local fixture user and private parent directory, in that order. This test creates and retains disposable databases. Use only a dedicated throwaway server. Run BACKUP_PEER_ROOT=/absolute/other-checkout php artisan test --filter=BackupParityTest. See DEVELOPMENT_HANDOFF.md for results.

## Repeated SQL trials and owner operations

BACKUP_EPHEMERAL_DRILL defaults to false. The default still requires a new, empty schema per trial. Enable only with an exclusive local test server, a dedicated Laravel connection with an absolute Unix socket and an empty control schema named nexvary_drill_main_* or nexvary_drill_me_* for this site. Disable external effects and event execution. Limit the account to this site's drill namespace and ensure it can inspect all objects there. Never give the drill account access to production. Do not enable on shared hosting without independently verified isolation and privileges. The adapter creates a fresh random database, imports and hashes a re-export and drops that new database only after successful comparison. A failure can leave a database requiring inspection. Never recycle or delete a schema by prefix.

A verified owner can queue a full backup, refresh its status, cancel before work starts or start/resume the same create operation. The installation and operations locks still apply. A stale operation ID is refused. A quarantined operation requires review. The daily schedule uses UTC. Cancelling a queued request does not disable the daily schedule.

Run standalone tests/backup-io.php with PHP assertions enabled and a fresh empty private directory. Faults are injected in a separate PHP process. Run BackupWorkflowTest with disposable in-memory SQLite only. For SQL run APP_ENV=testing php -d zend.assertions=1 tests/backup-database.php DRIVER SOCKET USER DIR against a dedicated disposable server with SOCKET inside DIR. Set NEXVARY_SITE_MODE=personal for the personal tree. The fixture provisions its own source, comparison and control schemas. Retire the disposable server as a unit.

## Phase IV operator checks

Use a distinct private cache and key per installation. Run PHP 8.4 artisan schedule:run every minute from that application's private directory using cPanel Cron Jobs. Confirm schedule:list and verify two increasing heartbeat timestamps. Set the opt-in daily hour in UTC (0–23). A missed day is coalesced on return. Reversing the clock cannot repeat a completed day. Choose an early warning at 50–70 percent. Existing higher thresholds stay active. Configure BACKUP_ALERT_EMAIL in the private environment. Failed delivery reserves five minutes, then a recurring event may retry. Successful delivery suppresses duplicates for one hour. Use an independent monitor for total Cron loss.

Sign in as a verified owner and open /secure-control/backups. Reconfirm the password when prompted. Queue one creation. Only a Pending creation may be cancelled. Start/resume, verification and restore are scheduled. Refresh after the five-minute tick and compare operation IDs and final status. An HTTP acknowledgement only records the request. Restore creates a private stage. Use the recovery runbook before retiring it. If the job stalls, check Cron output, latest heartbeat, installation marker, capacity and lock ownership. After process death a scheduler mutex can last 120 minutes. Never clear a live lock. Check nexvary:backup-health before retrying. Unknown cPanel quota requires an independent measurement.

On an isolated checkout run APP_ENV=testing php -d zend.assertions=1 tests/backup-scheduler.php EMPTY and php -d zend.assertions=1 tests/backup-interruption.php OTHER_EMPTY. Use different private temporary directories and enable pcntl. The scheduler test advances a virtual clock. The capacity workflow uses disposable ext4 and a corporate delta fixture on both branches.

### Personal first update

The installed rc.6.41 reads me-releases only. After approval verify the exact signed version with scripts/verify-personal-signature.py DIRECTORY VERSION REVIEWED_MANIFEST_SHA256. A trusted operator stages NEXVARY-ME-VERSION.zip, .files.json, .sig and finally .json in private me-releases. Keep me-trust.pub unchanged. The owner reviews the offer and confirms the request with their password. Stop traffic, workers and Cron before a trusted operator runs python3 /private/verified/me-update.py /private/installation apply requested --offline with its matching verifier and vault bridge. Check history, version, health and owner access before restarting. Future discovery and staging still require separate offline apply. No web process is authorized to assert offline maintenance.
