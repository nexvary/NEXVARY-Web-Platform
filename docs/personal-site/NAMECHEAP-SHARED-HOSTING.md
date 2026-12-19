# Shared hosting preflight for NEXVARY-ME RC6.42

**QA-04 open. Production on hold.** This is an external policy for one reviewed upgrade from RC6.41. The updater embedded in the signed archive has not changed. The check has no authority to approve deployment.

## Evidence and decisions

| Current condition | Security objective | Hosting limitation | Alternative | Evidence required | Residual risk | Acceptance |
|---|---|---|---|---|---|---|
| ea-php84 | Match the release runtime | CloudLinux can select a different package family or per-directory handler | Compare the actual worker to the CLI | Exact domain, canonical root, PHP 8.4 on both, execution UID, effective modules, limits and access | Requests can reach different pools | Require matching, recent evidence |
| php_fpm=1 | Preserve tested execution and permission semantics | LiteSpeed can route to LSAPI even when a cPanel package exists | Classify server and SAPI separately | Trusted worker observation and exact-stack signed cycle | OpenLiteSpeed is not commercial LiteSpeed | Apache/FPM eligible for further checks. LSAPI unsupported for production |
| Numeric byte maximum | Keep rollback space available to this account | A display of unlimited may accompany a null ceiling | Enforced account entitlement covering all recovery phases | Operator guarantee, policy checks, filesystem bytes and inode headroom | Other tenants may allocate storage | Block absent or unenforced guarantees |
| Numeric file limit | Prevent partial extraction and unusable snapshots | StatsBar can omit fileusage | Local Quota inode pair | Count, maximum and filesystem availability | Concurrent allocations | Reject disagreement or insufficient headroom |
| Original six-copy estimate | Protect staging, backup and recovery | Small source, large candidate, database expansion, allocation blocks | Add archive and expanded size, dump factor and entry overhead | Exact pinned archive and mounted volume metrics | Workload-dependent growth | Repeat measurements and require continuous guard |

Laravel 13 and composer.json allow PHP 8.3 or later within their constraints. The release manifest and the qualified operator path narrow this to PHP 8.4. The package label and FPM flag are hosting conventions. The safety objectives are runtime equivalence and isolation.

## How the external gate works

Use reviewed scripts from the same commit, outside the installation, owned by the operator and protected from other writers. Use the installation owner, never root. Keep the inventory outside public directories. Do not invoke this on a live host without a separate, authorized access route and a review of PHP startup, the autoloader and configuration. The Python import loads me-host-policy.py beside the gate.

Read-only inspection in a disposable lab or an approved private execution environment:

```sh
/opt/alt/python311/bin/python3.11 -IB scripts/me-host-gate.py "$ROOT" "$RC641_INVENTORY" "$PERSONAL_DB" --json
```

Use an independently verified database identifier and interpreter path. The example is specific to the previously observed CloudLinux runtime. The JSON switch cannot be combined with application of an update. A normal completed assessment returns one JSON document on stdout with checks, reserve and status. Exit 0 means checks passed. Exit 1 blocks. Invalid usage can exit 2. Startup or argument failures may precede JSON output. Without JSON the gate retains the reserve message and blocking exit convention.

1. Validate the installed public inventory, private directories, vault, trust, backup key, operation marker, history, lock and pinned Composer dependencies. The gate reads a pre-existing lock without creating one. It refuses unverified executable cache configuration. It neither boots Laravel nor requests a web session. The private CLI probe still loads verified Composer code and, when independently attested, cached PHP configuration. Review side effects before a live run.
2. Read LangPHP/php_get_vhost_versions and DomainInfo/single_domain_data. Only the known disabled MultiPHP response is treated as absence. The target must map unambiguously to its own public root. Reject cross-source mismatches. The legacy live_account function remains a response regression helper. It does not authorize application.
3. Confirm actual PHP worker evidence independently. The installed health endpoint exposes health, without SAPI or extensions. Do not use its 200 status, a plan name, headers, screenshots, account defaults or CLI output as substitutes. No diagnostic endpoint is installed by this change.
4. Check PHP CLI, local MySQL-compatible PDO configuration, selected database, key table readability and schema size within a read-only transaction. No row values are returned. Check client and dump executables as well. Required modules combine Composer production requirements with release and backup code. See EXTENSIONS in me-host-policy.py. The worker must report usable limits and evidence of testing those limits.
5. Check RC6.42 manifest pin, detached Ed25519 signature, publisher, version, predecessor, ZIP and inventory digests. Stream the member content and compare every digest. No extraction occurs during this check. The updater retains its own signature, lock and snapshot checks.
6. Read StatsBar/get_stats and Quota/get_local_quota_info. Cross-check numeric byte and file data. A missing record is not a zero. A rounded display is not a byte count. An unlimited display alone is classified as UNKNOWN_QUOTA. A verified unmetered plan still blocks unless the operator enforces the required account capacity through recovery. Reject a conflicting numeric ceiling. Independent inode evidence is mandatory.
7. Require an offline restoration rehearsal, independent verified backup, denial of private paths and active writer isolation. Recheck before a separately authorized switch. The application request must still match the release and digest. The preflight cannot hold the updater lock across process handoff. The original updater takes an exclusive lock, makes and extracts its snapshot, checks the inventory before rename and records failure or recovery. Never terminate the updater on a generic probe timeout during rollback.

## Operator evidence contract

The integration point is a **proposed local operator API**. It is not a documented Namecheap service. No server implementation is installed or presumed. The production decision requires independent worker and recovery evidence even on fixed plans. This is stricter than the original account-only check. A trusted equivalent adapter requires review and tests. A customer-written JSON file, environment switch or manual ticket cannot grant a pass.

The optional Linux client connects only to the fixed UNIX socket in the policy module. It checks every parent, the socket type, root ownership, unsafe permissions and peer UID using SO_PEERCRED. The provider must also authenticate the caller. A request carries a fresh nonce, owner UID, hostname, canonical document root, filesystem device and pinned candidate digest. A single response must echo the exact binding and use a UTC epoch sampled within 30 seconds. The client rejects duplicate keys, stale records, oversized frames and timeouts. All records should reflect the real worker, including any routing or directory overrides. The provider should reject heterogeneous pools.

| Response section | Required meaning |
|---|---|
| web | hostname, docroot, uid, php major.minor, server, sapi, private_access, lower-case extensions, memory_bytes, upload_bytes, post_bytes, execution_seconds and limits_rehearsed |
| capacity | For unmetered plans, plan=unmetered, medium=account-entitlement, positive guaranteed_bytes, policy_ok, all_limits_checked, exclusive, through_recovery and enforced. The entitlement must already exist and survive failures. The probe never reserves space. |
| recovery | independent_backup_verified, restore_verified, rollback_history_verified, private_paths_denied, writers_quiesced, offline, capacity_guard_active, database_reserve_verified, temporary_space_verified and retention_verified. Each must be a true boolean backed by current operator controls. |
| verified_cache_sha256 | Independent digest of an approved cached PHP configuration if present. Never echo contents or credentials. |

The operator must derive the receipt from actual observations and supervised drills under the same release, owner and deployment conditions. A refresh cannot establish recovery by merely echoing the caller. No native authenticated worker source on this account has been demonstrated. If unavailable, restrict the result to BLOCKED and qualify a provider-backed execution environment separately.

## Storage model

Let T be the logical or allocated size, whichever is larger per entry, of the private and public trees including media, plus one filesystem block per entry. D is data plus indexes. A is the archive size. X is the sum of member sizes plus a block per file and directory. N and M count current and expanded entries.

- Minimum additional bytes = 6 × (T + 3 × D) + 2 × (A + X) + 512 MiB.
- Minimum additional entries = 6 × N + 2 × M + 20,000.

This retains both previous floors. Existing occupied blocks and retained archives already reduce available capacity. The model intentionally charges the current tree again for staging copies, snapshot, encrypted archive, re-extraction, rollback and recovery work. Two payload budgets cover archive copying, extraction and transient copies. The dump allowance covers common textual and binary expansion. Metadata, temporary files and drift have extra headroom. No fixed multiplier proves all SQL dumps, migrations, caches or concurrent growth fit. A separate recovery, retention, database-volume and temporary-space guarantee is mandatory. The swap requires a single device for source, vault, release and public staging. Other layouts are unsupported. No sparse reservation, tiny write test or shared pool size satisfies account entitlement.

## Sources consulted 2026-12-19

* [Namecheap shared specifications](https://www.namecheap.com/hosting/shared/), [server software](https://www.namecheap.com/support/knowledgebase/article/129/22/what-version-of-the-software-is-used-on-your-servers/) and [PHP version selection](https://www.namecheap.com/support/knowledgebase/article.aspx/9417/2219/how-to-change-php-version-and-update-php-extensions-on-shared-servers/). Selector support includes per-domain differences. Verify each subdomain.
* [Unmetered policy](https://www.namecheap.com/support/knowledgebase/article.aspx/9792/22/unmetered-hosting-policy-explained/), [acceptable use](https://www.namecheap.com/legal/hosting/aup/), [LVE](https://www.namecheap.com/support/knowledgebase/article.aspx/1127/103/a-handy-guide-to-resource-limits-or-what-is-lve/) and [backup policy](https://www.namecheap.com/support/knowledgebase/article.aspx/156/22/do-you-have-server-backups/). Check account-wide category limits including 10 GB categories for archives/images, media, databases/dumps and compiled files, plus CPU, memory and entry processes. Weekly backup eligibility can end above 25 GB or 200,000 inodes. Stellar Plus AutoBackup has a separate 25 GB limit. Reconfirm current scope and retention with the provider.
* cPanel [UAPI](https://api.docs.cpanel.net/cpanel/introduction), [LangPHP](https://api.docs.cpanel.net/openapi/cpanel/operation/php_get_vhost_versions/), [DomainInfo](https://api.docs.cpanel.net/openapi/cpanel/operation/single_domain_data/), [StatsBar](https://api.docs.cpanel.net/openapi/cpanel/operation/get_stats/) and [local Quota](https://api.docs.cpanel.net/openapi/cpanel/operation/get_local_quota_info/). Account feature entitlements govern availability.
* [CloudLinux Manager](https://docs.cloudlinux.com/cloudlinuxos/lve_manager/), [CloudLinux components](https://docs.cloudlinux.com/cloudlinuxos/cloudlinux_os_components/), [LiteSpeed cPanel PHP](https://docs.litespeedtech.com/lsws/cp/cpanel/php/) and [PHP Selector](https://docs.litespeedtech.com/lsws/cp/cpanel/php-selector/). Package family and actual handler are different facts.
* [PHP SAPI](https://www.php.net/manual/en/function.php-sapi-name.php), [PHP-FPM](https://www.php.net/manual/en/install.fpm.php) and [Laravel 13 deployment](https://laravel.com/docs/13.x/deployment). Worker SAPI and CLI are separate observations.
