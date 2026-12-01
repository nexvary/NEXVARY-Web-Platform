# Mail Center V1 live acceptance

The qualified application commit is `29fa672946b820b756316c9dc90a14d9796aa210`. The authorized candidate is internal version `1.0.815`. Its verified source, checksum and rollback results are recorded in the release evidence. [Candidate qualification](UPDATE-CHANNEL.md#v1-core-internal-candidate-qualification)

## Owner handoff

GitHub lists no environments or deployments for this repository in the current integration. The execution environment has no staging secret bindings or provider access. No staging URL, hosting resource, test mailbox or recipient has been verified for this task. The existing Coolify workflow labels its deployment as production. The repository also documents Namecheap cPanel hosting. A delegated staging resource is needed before either can be used for live acceptance. [Deployment architecture](../DEPLOYMENT-ARCHITECTURE.md) · [GitHub Environments](https://github.com/nexvary/NEXVARY-Web-Platform/settings/environments)

| Service | Action for the authorized owner | Why and where |
| --- | --- | --- |
| Existing hosting and HTTPS | Designate an existing isolated HTTPS staging app or hosting account and grant access scoped to that resource. Provide the approved origin and deployment target. Verify a separate runtime identity, application directory, private storage, logs and database. Supply a staged owner account and complete its two-factor enrollment through the normal login path. | Enables deployment and isolation checks. Use the existing plan only if it can isolate production files and credentials completely. Any new paid resource or production DNS change requires separate approval. [Namecheap hosting dashboard](https://ap.www.namecheap.com/hosting/list) |
| Google Workspace / Gmail | Designate an authorized test mailbox and register a staging web OAuth client with the exact Google callback. Enable Gmail API and complete applicable consent requirements. | Use `openid`, `email` and `https://www.googleapis.com/auth/gmail.modify`. Put the client ID and secret into the staging host's secret settings. [Google Cloud credentials](https://console.cloud.google.com/apis/credentials) |
| Microsoft Entra / Outlook | Designate an authorized test mailbox and register a separate staging web app with the exact Microsoft callback and applicable delegated consent. | Use delegated `User.Read`, `Mail.ReadWrite` and `Mail.Send`, with `offline_access` for refresh. Put the client ID and secret into the staging host's secret settings. [Microsoft Entra admin center](https://entra.microsoft.com/) |
| Custom SMTP and IMAP | Designate a test mailbox with provider-supported credentials and an approved sending domain that can be verified. Approve the SMTP and IMAP hostnames. | Enter mailbox credentials through the staging owner console. Use verified SMTP TLS on 465 or required STARTTLS on 587 and IMAP TLS on 993. Only the approved test domain is in scope for TXT proof and SPF, DKIM or DMARC inspection. |
| Recipients and artifact storage | Approve exact test addresses, including any aliases, for all To, Cc and Bcc destinations. Designate a private durable artifact location with restricted read access and a retention policy. | Put approved addresses in `NEXVARY_MAIL_STAGING_RECIPIENTS` in the staging configuration. The candidate is currently retained in the restricted task workspace, subject to its lifetime. [Candidate retention](UPDATE-CHANNEL.md#candidate-readback-and-retention) |

Use provider and hosting configuration screens or the organization's secrets manager for credentials. Start with any individually approved provider as soon as the isolated staging target and its allowed recipients are available. [Staging configuration and preflight](STAGING.md) · [Provider callbacks](PROVIDER-SETUP.md)

## cPanel preflight — 2026-11-30

The existing cPanel session and hosting subscriptions were inspected. The active Stellar Plus account hosts the production domain. The Domains interface can assign a distinct document root under that same account. It supplies no separate runtime identity for staging. The Cron Jobs interface permits intervals of five minutes or longer. This target is **NO-GO** for the [staging runbook](STAGING.md), which requires a dedicated account or host and Laravel Scheduler every minute. The account PHP selector shows PHP 8.4. PHP CLI and staging runtime compatibility were not verified. No hosting resources, DNS records, mailboxes or cron jobs were changed.

The [Release Gate run](https://github.com/nexvary/NEXVARY-Web-Platform/actions/runs/46470186392) exposes a screenshot artifact for the tested application commit. The candidate ZIP archives are documented in the prior private task workspace and were unavailable for an independent hash check during this preflight. Keep the candidate private. [Archive readback and retention](UPDATE-CHANNEL.md#candidate-readback-and-retention)

## Staging deployment proof

The designated Lightsail instance in Frankfurt was inventoried read-only. Ubuntu 24.04, cron, Docker and nginx are present. Existing services occupy the instance and share its 1 GiB memory. That target is **NO-GO** under the isolation and service continuity requirements. A dedicated host with HTTPS and one-minute scheduling remains necessary for provider acceptance. [Scheduler compatibility](DEPLOYMENT.md#shared-hosting-scheduler-compatibility)

### Lightweight Frankfurt lab reassessment (2026-11-30)

Read-only browser SSH inspection of the existing Lightsail instance in `eu-central-1` confirmed Ubuntu 24.04.5 LTS, 909 MiB RAM, 407 MiB available at the observed baseline, 296 MiB of 2 GiB swap in use, and 30 GiB of available root storage. Memory pressure was near zero and the five interval samples showed no active swap transfers. Nginx, Docker and cron were active, alongside five existing containers. The Docker statistics displayed the host memory total as the limit for each container. cgroup v2 was available. OpenSSL and cURL were present. PHP CLI and the SQLite CLI were absent, PHP 8.4 FPM was inactive, and the configured APT indexes did not offer PHP 8.4 CLI. Loopback port 8085 had no TCP listener, the proposed application directory was absent, and the proposed staging hostname did not resolve from the host.

**NO-GO for deployment on this host.** At the proposed 256–384 MiB application budget, the measured baseline would leave approximately 151–23 MiB for existing workload growth. The short observation did not establish sufficient peak headroom or verified isolation for the existing services. No runtime, staging database, scheduler, or owner account was provisioned. No existing service, DNS record, or swap setting was changed. HTTPS and all live provider checks remain blocked. This reassessment supplies no new V1 acceptance evidence.

An isolated loopback HTTPS exercise on the qualified source commit used PHP 8.4, a separate key, a private SQLite database and a synthetic recipient allowlist. Fresh migrations, staging preflight and the actual scheduler entry passed. The client verified the fixture certificate and received HTTP 200 for `/health`, `/up` and the login page. The staging session cookie was Secure, HttpOnly and host-only. Requests for the environment file, database, log and package paths returned HTTP 403 or 404. Fresh CLI processes exercised database-backed dispatch recovery, cancellation and allowlist rejection. No real mailboxes or OAuth registrations were configured in this fixture.

On the approved resource, use a clean staging installation or the approved official baseline, an independent key and host-only cookies. Verify from the hosting configuration that the staging process cannot read production databases, runtime keys, sessions or mailbox secrets. Inspect inherited database settings including `DB_URL` before connecting. Install the verified internal update and activate Mail Center explicitly through the staging owner console. Record sanitized results from `php scripts/check-mail-staging.php`, `php artisan migrate:status`, `php artisan schedule:list`, HTTPS health, staging owner login and the enabled Mail Center view. The packaging workflow excludes development scripts. On a split cPanel install, copy the preflight script from the qualified commit into the private application directory at `scripts/check-mail-staging.php`, then run it there. The same checks on a disposable loopback fixture are local evidence.

### Dedicated Montreal staging preflight (2026-11-30)

Lightsail reported both status checks passed for the dedicated Montreal instance. SSH confirmed Ubuntu 24.04.5 LTS, two vCPUs, 1,905 MiB RAM with 1,512 MiB available, no swap, and 56 GiB available on the root filesystem. Cloud-init completed and NTP was synchronized. OpenSSH configuration validation and reload passed. Effective configuration denies direct root and password login, retains public-key authentication, and limits authentication attempts to four. Browser SSH remained available.

The edge firewall was restricted to Lightsail browser SSH on both address families. A fresh browser SSH connection succeeded after the change. UFW was enabled with default-deny inbound policy. The confirmed administrative account was created with sudo group membership and a locked password. External administrative login remains pending an approved source and key.

The qualified source commit `29fa672946b820b756316c9dc90a14d9796aa210` passed the off-host Vite build and was installed fresh under `/srv/nexvary-mail`. The locked Symfony dependencies require PHP 8.4.1 or higher, so the deployment used official PHP 8.4 FPM, Composer and Node images. The isolated PHP 8.4.28 runtime passed Composer platform checks and loaded PDO SQLite, cURL, Mbstring, OpenSSL, Intl and ZIP. The runtime image ID is `sha256:905255195dc6af67f06fecf03879577e372c8b9de3733664c712f2871c3a2052`. FPM runs as a dedicated unprivileged identity with a read-only root filesystem, two children at most, a 384 MiB cgroup limit and a loopback listener. The observed container usage was 28.81 MiB, with 1,314 MiB available on the host at that measurement.

Nginx loopback TLS with explicit fixture certificate verification returned HTTP 200 for `/health`, `/up` and the login page, HTTP 302 for an anonymous Mail Center request and HTTP 404 for the environment file, database, log and package paths. The application session cookie was Secure, HttpOnly and host-only. A one-minute systemd timer ran Laravel Scheduler automatically with exit status zero. SQLite completed 32 migrations. An SQLite backup was restored to a separate private file and passed its integrity check with all 32 migration records. This restore verified the freshly migrated database only.

The existing mail hostname serves active SMTP and IMAP endpoints. Its A and MX records were left intact. A temporary DNS-01 TXT record issued a Let's Encrypt certificate for the approved hostname, after which the challenge record was removed. Nginx serves the trusted chain on the private loopback listener. The health endpoints and login page returned HTTP 200 with standard CA and hostname validation. The certificate expires on 2027-02-28 and requires manual DNS renewal. Public routing, staging owner login and 2FA, authenticated browser checks and real provider delivery remain pending. No test owners or provider credentials were provisioned. The empty allowlist blocks provider dispatch and the staging preflight reports this required input as pending work. No candidate archive was published and no V1 criterion changed status.

### Montreal public HTTPS verification (2026-11-30)

The approved staging hostname is [mail-center.nexvary.com](https://mail-center.nexvary.com). Its new IPv4 A record resolved on both authoritative nameservers and an independent recursive resolver. The zone default TTL is 14,400 seconds. The existing mail hostname and MX answers remained unchanged. The Lightsail edge permits HTTP and IPv4 HTTPS, with SSH restricted to the Lightsail browser. PHP-FPM remains bound to loopback.

The running application at `29fa672946b820b756316c9dc90a14d9796aa210` retained its key, SQLite database and per-minute scheduler. The configuration cache was rebuilt for the new HTTPS origin. Nginx rejects unknown TLS hosts and direct PHP entry, serves the named HTTP-01 webroot, and redirects HTTP to HTTPS with status 308. The dedicated Let's Encrypt certificate passed validation for the new hostname and expires on 2027-02-28. The active Certbot timer uses webroot renewal with an Nginx validation and reload hook. The targeted dry run, including the deploy hook, succeeded.

An external browser opened the root, `/health`, `/up` and the English and Arabic login page. The anonymous Mail Center route redirected to the login page. HTTPS requests for private configuration, database, log and archive paths returned 404, and a POST without CSRF returned 419. The staging preflight passed origin, key, debug, encrypted host-only HTTPS session and exact recipient allowlist checks. A network-disabled container verified that a synthetic encrypted draft in a backup restored to separate SQLite and decrypted to its expected body and recipients. The running staging database did not receive fixture data.

Namecheap's cPanel hosting server passed TLS hostname and chain verification from Lightsail on SMTP 465, SMTP STARTTLS 587 and IMAP 993. This establishes transport reachability. Mailbox authentication and delivery, owner login and 2FA, and authenticated UI evidence remain pending. Google and Microsoft staging credentials remain pending. The deployed callback route is `/secure-control/mail-center/accounts/{provider}/callback`. No V1 criterion changed status.

## Provider acceptance matrices

### Gmail / Google Workspace

| Stage | State | Evidence or remaining work |
| --- | --- | --- |
| Configured and connected | **BLOCKED** | Awaiting an approved staging OAuth client, mailbox and recipient. |
| OAuth and account operations | **LOCALLY VERIFIED** | Tests cover callback state, selected-account reconnect, disable and refresh with simulated OAuth. Live consent, actual refresh and account state are pending. [OAuth tests](../../tests/Feature/MailCenterOAuthTest.php) |
| Send, receive and folder operations | **BLOCKED** | After authorization, verify a received copy for send, reply, reply-all and forward. Compare attachment hashes and test Inbox, read state, Archive, pagination, History resume, deduplication and provider backoff. [Inbox tests](../../tests/Feature/MailCenterInboxTest.php) · [Folder tests](../../tests/Feature/MailCenterFoldersTest.php) |

### Microsoft 365 / Outlook

| Stage | State | Evidence or remaining work |
| --- | --- | --- |
| Configured and connected | **BLOCKED** | Awaiting an approved Entra app, delegated consent, mailbox and recipient. |
| OAuth and mailbox operations | **LOCALLY VERIFIED** | Callback, linking, refresh, Graph Delta and selected-account boundaries have simulated tests. [OAuth tests](../../tests/Feature/MailCenterOAuthTest.php) · [Inbox tests](../../tests/Feature/MailCenterInboxTest.php) |
| Send, receive and folder operations | **BLOCKED** | Verify actual consent, refresh, received copies, reply and forward, attachment hashes, folder moves, pagination, read state, Delta resume, deduplication and Retry-After. [Delivery tests](../../tests/Feature/MailCenterDeliveryTest.php) · [Folder tests](../../tests/Feature/MailCenterFoldersTest.php) |

### Custom SMTP/IMAP

| Stage | State | Evidence or remaining work |
| --- | --- | --- |
| Configured and connected | **BLOCKED** | Awaiting approved SMTP and IMAP credentials, hostnames, recipients and a verifiable sending domain. |
| Transport and mailbox operations | **LOCALLY VERIFIED** | The isolated TLS fixture covers certificate names, authentication, UID resume, duplicate prevention, headers, attachment bytes and read-only folder browsing. [TLS integration](../../tests/Fixtures/mail-transport-integration.php) |
| Folder capabilities | **UNSUPPORTED** | IMAP folder browsing is read-only and does not offer folder moves. Synchronized Inbox read and star flags have separate support. [Provider capabilities](PROVIDER-SETUP.md#inbox-state-and-moves) |
| Receive, recover and verify sending domain | **BLOCKED** | Verify actual TLS logins, delivery and receipt, UID recovery, deduplication, headers, reply threading, attachments, recovery after connection or authentication failure and applicable SPF, DKIM and DMARC records. |

## Common live evidence

- Scheduling and cancellation are **BLOCKED** until an approved staging sender and recipient are available. Schedule two separately approved drafts. Check the intended UTC deadline and actual delivery time for one received copy. Cancel the other before its due time and reconcile the staging Outbox, scheduler log and provider mailbox after the deadline. Observe retry and ambiguous outcomes within the test plan and check that ambiguous attempts are never replayed automatically. [Local delivery tests](../../tests/Feature/MailCenterDeliveryTest.php)
- The staging security and recipient checks are **BLOCKED** on the same target. On staging, verify owner-only access, independent sessions, CSRF, OAuth callback protections, encryption, attachment authorization, account isolation, safe rendering, confirmation and edge-log redaction. Inspect allowlist behavior for drafts, correspondence, scheduling and review after failure. Use a synthetic address excluded by the allowlist and verify denial before provider contact. [Local allowlist tests](../../tests/Feature/MailCenterStagingTest.php)
- Record tested commit, staging environment identifier, provider, test case, observed result, evidence reference and remaining limitation. Mark Configured, Connected, Live Verified or Failed only with a corresponding observation. Keep mailbox contents, OAuth query strings, credentials and actual recipients in the approved private systems. Use synthetic case IDs, attachment digests, redacted header observations and timestamps in shared evidence.

## Montreal 2.1.0 offline staging qualification (2026-12-01)

- Source `2b76a4013f3667474822609aa7a45baacacd8691`. The retained signed Standalone ZIP matched SHA-256 `9d436bda149f33851af10a9e1bb5553d66b65f58b1a589f0efc1c785cd1fcad1`.
- The existing Montreal host reported two vCPUs, 1,234 MiB available RAM, 51 GiB available disk and load averages of 0.12, 0.14 and 0.17. The offline application container used a distinct unprivileged user and group, no network, a read-only root filesystem, dropped capabilities, a 256 MiB memory limit and a half-core CPU limit. Production data and signing paths were absent.
- Fresh SQLite migrations and integrity passed. The user, mailbox, draft, delivery and session tables were empty. A separate application key, private daily logs, the dedicated SQLite connection, encrypted host-only Secure and HttpOnly session configuration and recipient denial with an empty allowlist were verified. No staging listener, scheduler or external provider was enabled.
- The isolated image reported PHP-FPM 8.4.28 and qpdf 12.3.2. `php tests/standalone/pdf-metadata.php` passed against the staged application with networking disabled. The fixture covers document information and XMP cleanup, preservation of original and page content, and refusals for signed, encrypted, malformed and incremental PDFs.
- V1-11 remains blocked. The inspected certificate covers the production hostname only and the existing local TLS listener serves production. Live acceptance requires an approved distinct HTTPS origin with a trusted certificate, owner provisioning and MFA, exact approved recipients, and provider credentials and consent via secure staging interfaces. Namecheap authentication, Google and Microsoft OAuth, and real-client messaging, scheduling, delivered headers and rendering are pending. Production HTTPS health returned OK.

## Montreal internal acceptance channel handoff (2026-12-01)

The owner designated the existing Montreal owner console for internal acceptance. A fresh protected backup captured SQLite, the original application configuration and key, attachment storage, and runtime and scheduler configuration. A network-disabled restore verified SQLite integrity and decrypted the original draft. The database held one owner and one draft, with no linked mail accounts, attachments or delivery rows.

PHP-FPM 8.4.28 now runs qpdf 12.3.2. Only the scheduler launcher was replaced in the agent directory. Maintenance reached idle with the shared runtime lock held, the agent mount stayed read-only, and the installed verifier and public pin matched their pre-change digests. HTTPS health passed after releasing the lock. The launcher service succeeded, heartbeat advanced and the service list showed one Mail Center scheduler timer.

The existing Standalone HTTPS channel serves the signed 2.1.0 manifest and ZIP with matching digests. The installed Update Worker accepted the manifest for the current 2.0.1 baseline. The owner console displayed **Update available 2.1.0** after a successful update check. Installed version remained 2.0.1 and the owner will initiate installation. The offline staging tree was removed after verifying it had no attached containers, mounts or configured services. The retained signed candidate and backups were preserved.

ZIP SHA-256: `9d436bda149f33851af10a9e1bb5553d66b65f58b1a589f0efc1c785cd1fcad1`.

V1-11 remains blocked pending the owner-led installation followed by approved live Namecheap SMTP/IMAP, Gmail and Microsoft 365 tests. Live templates, confidential mail, attachments, scheduling and privacy checks also remain pending.
