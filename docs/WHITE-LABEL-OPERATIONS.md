# Independent corporate platform — operations

Development edition 0.3.0-dev. Do not represent this package as a commercially licensed final release. One customer per independent installation/database. Keep application code outside the public document root, with `site_app` and `public_html` as siblings. Never reuse another installation's database, environment, APP_KEY, sessions or provider credentials.

## Fresh installation

1. Extract the package into a new hosting account/directory, preserving empty runtime directories. Use PHP 8.4+ CLI and web runtime with PDO (SQLite or MySQL), cURL, DOM/XML, mbstring, OpenSSL, fileinfo, tokenizer and ZIP; sodium is additionally required for signed updates. Configure an isolated MySQL/MariaDB database or an absolute SQLite path outside public_html.
2. Copy `site_app/.env.example` to `.env`; set APP_URL and WHITE_LABEL_ORIGIN to your HTTPS origin and set database/SMTP configuration. Keep APP_DEBUG=false and secure/encrypted sessions enabled. Generate a unique key with `php artisan key:generate`.
3. Run `php artisan white-label:preflight`, then `php artisan white-label:install owner@YOUR-DOMAIN`. The installer initializes migrations and privately prompts for a new owner password. Existing accounts are never replaced. No owner password is passed in shell arguments.
4. Review company branding, actual multilingual content, privacy/terms, legal identity and imagery before enabling indexing. Organization JSON-LD uses branding; optional typed schemas must describe actual visible content. FAQ data is also rendered visibly. Core features require no external account, root access, Redis or permanent worker.
5. Enable MFA for the owner through account security. Review other administrators and session access. The application updater preserves account/environment data but is not a substitute for independent backups.

## Scheduling and retention

In the application directory, configure cPanel cron once per minute:

```
* * * * * /absolute/path/to/php /absolute/path/to/site_app/artisan schedule:run >> /absolute/private/path/scheduler.log 2>&1
```

Use the PHP CLI binary matching the web runtime. `white-label:scan-tick` processes one queued public resource per minute (at most four requests including same-origin redirects; 8-second request timeout). Scans cover up to 24 registered public page/translation and discovery URLs, plus two explicit optional probes. `white-label:maintenance` runs every five minutes for alert delivery, integrity review and retention. Enable local daily SEO audits from Traffic & alerts. Without cron, jobs remain pending; System health displays recorded heartbeats rather than assuming success.

Traffic analytics are opt-in and respect DNT. Raw IPs, full user agents, query strings, authorization headers, passwords and form contents are not stored in analytics/security signals. Daily keyed IP hashes estimate visitors; shared IPs undercount and midnight can double-count. Referrers retain only a hostname. Traffic retention is 30 days; security events, alerts, provider snapshots and completed/failed scans 90 days. The append-only administration audit chain is separate and is not truncated by these jobs. Publish a suitable installation privacy notice before enabling collection; an automatic footer notice appears when analytics are enabled.

Alerts are persisted in-app with an atomic hourly deduplication bucket. Set MAIL_MAILER=smtp and configure the SMTP host, authentication, TLS and sender before setting an alert address. Logging/array mailers are never marked as successful external delivery. SMTP socket timeout is capped at 15 seconds for this cron process. Maintenance processes up to 20 eligible attempts per run. Transport failure schedules up to three automatic attempts, with two- then ten-minute delays; maintenance cadence can delay a due attempt further. Each attempt has a separate history row. A sent status means the SMTP transport accepted the message, not proof of inbox receipt.

Interrupted pending attempts become uncertain after 15 minutes and are never automatically replayed. The owner can explicitly request one further attempt after a one-minute cooldown, capped at five lifetime attempts, while accepting possible duplicate mail. Acknowledgment prevents future queued/retry work; already in-flight mail cannot be recalled. SMTP retries can duplicate messages after ambiguous network failures; exactly-once inbox delivery is not promised. Provider exception text and credentials are not stored in delivery history. These signals are not confirmed attacks. No webhook delivery is configured.

Daily optional tasks are separately enabled from Traffic & alerts: a passive ownership-verified network assessment (never sensitive-file probes), connected-provider measurements, and OSV dependency checks with explicit package-name/version disclosure consent. A manual successful Search Console synchronization selects the property used by future daily syncs. The durable scheduler deduplicates each task/origin/calendar day, processes one task per minute, and revalidates consent, origin, connection and ownership before executing queued work. Cancelled consent, changed scope, missing connections and queued work older than 24 hours are cancelled rather than silently executed. An interrupted running job is recorded as failed rather than automatically replayed. Provider failure is not a clean result; inspect the recorded outcome and alert. API quotas can be consumed only after the relevant setting is enabled and a connection is configured. Scheduler/scan locks expire after five minutes, maintenance locks after ten, so interrupted cron locks do not silently block the installation for a full day.

Security health is a transparent equal-weight percentage of measured checks, with coverage displayed. Unknown source integrity, missing backup evidence and unavailable/stale network or dependency measurements are excluded rather than passed. Network/advisory observations expire after 24 hours; advisory observations are also invalidated by a changed composer.lock fingerprint. Header presence is only a presence check, not full policy validation. This index is not a security certification or proof that vulnerabilities are absent. Repeated unmatched GET requests and rejected branding uploads produce minimized signals when detection is enabled; ten 404s or five upload/authorization/login/rate signals in five minutes raise an hourly-deduplicated warning, not a confirmed-attack classification. Unmatched paths and rejected filenames/content are not retained.

## Geographic and IP access policies

Policies last 1–168 hours and can be revoked from the owner-only interface. Precedence: owner/admin/authentication/recovery routes are exempt; exact-IP allow overrides IP block; then country block applies; an active country allowlist denies all other/unknown countries. Monitor-only records a signal when detection is enabled. The fixed administration/authentication exemptions cannot be disabled by web policies. Failed-login throttles remain active; public request limiting does not replace a CDN or network firewall.

Country and CF-Connecting-IP headers are ignored unless the immediate REMOTE_ADDR matches a deployment-configured trusted proxy CIDR in WHITE_LABEL_COUNTRY_PROXIES (comma-separated). Configure only verified infrastructure CIDRs and ensure the origin cannot be reached through an untrusted intermediary that can inject these headers. Do not trust arbitrary X-Forwarded-For values. Without a trustworthy country source, country is unknown; a country allowlist therefore denies ordinary public access. GeoIP is approximate and VPNs/proxies can bypass geographical restrictions.

Emergency CLI recovery:

```
php artisan white-label:access-recover
```

This revokes application policies without disabling authentication. CDN/provider restrictions must be recovered at the provider separately.

## Authorized network checks

Set the correct public HTTPS installation origin. Verify ownership from Site assessment: the application creates a random challenge and checks its own fixed well-known route. Ownership expires after 30 days and does not transfer when the origin changes. Queue a scan only with explicit authorization. Default checks use public pages, robots.txt and sitemap.xml. Sensitive-file GET probes are disabled unless separately authorized. No exploitation, login guessing or arbitrary target URL is supported. The optional OSV advisory lookup separately requires explicit consent to send production Composer package names/versions to the public OSV API; it sends no source or credentials, marks skipped versions/pagination as incomplete, and does not invent severity ratings. OSV snapshots appear under saved provider results.

The client restricts HTTPS/443, hostname, public DNS addresses, approved paths and locale queries; rejects mixed public/private DNS answers; pins a validated address with cURL; disables proxies and automatic redirects; checks every redirect and caps response bodies. Scan failures produce a recorded alert. Actual HTTP status/response timing/header presence and basic markup findings are diagnostic evidence, not a claim of comprehensive TLS auditing or freedom from vulnerabilities. Secret response bodies are discarded rather than logged. Core Web Vitals require the separate provider integration.

## Optional providers

Credentials are encrypted with this installation's APP_KEY and never returned to the browser. Back up the APP_KEY securely; losing it prevents decryption. Opening provider pages does not contact external services. Provider requests use fixed API endpoints and disable redirects.

Google OAuth setup requires deployment variables WHITE_LABEL_GOOGLE_CLIENT_ID, WHITE_LABEL_GOOGLE_CLIENT_SECRET and WHITE_LABEL_GOOGLE_REDIRECT_URI. Register the exact HTTPS callback `/YOUR_ADMIN_PREFIX/integrations/google/callback` with Google and enable Search Console API. The owner authorizes only webmasters.readonly through state/expiry/PKCE controls. Only verified properties matching this installation are exposed. Metrics are actual provider results; top query/page rows are limited and are not an exhaustive export. There are no indexing guarantees or ranking predictions. Real account/OAuth consent-screen approval is an external prerequisite.

PageSpeed API key enables a mobile homepage Lighthouse measurement. Enable CrUX API on the same project for field data when available. Laboratory LCP/CLS/TBT and CrUX p75 LCP/INP/CLS are distinct; unavailable field data stays unavailable. API quotas, plan restrictions and sparse datasets can prevent measurement.

Cloudflare integration is read-only. Use a token limited to Zone Read and Rulesets Read for the intended zone. The adapter verifies the zone matches the installation and shows available custom-rule visibility. It neither assumes plan features nor modifies WAF rules. Geographic enforcement in this version is application-layer; use provider controls separately for edge enforcement. Full network IDS/IPS is not provided.

Disconnect removes local encrypted credentials and snapshots. Revoke tokens at the provider to invalidate other copies.

## Source integrity

After verifying a trusted installation/deployment, explicitly accept a source baseline:

```
php artisan white-label:integrity-baseline VERIFIED_RELEASE --accept
php artisan white-label:integrity-check
```

Changes to PHP source in app/routes/config are reported; .env values, uploads, logs, dependencies, templates and built assets are not hashed by this monitor. Deployment changes require review before accepting a new baseline. A local administrator with code/database control can tamper with local baselines; keep independent backups or external monitoring for stronger attestation.

## Backups, updates and rollback

Before any upgrade, retain the previous verified code package and an independent hosting backup of the database, `.env`, APP_KEY and private storage. Test restoring that backup into an isolated account. For SQLite use a consistent database backup (SQLite backup API or VACUUM INTO), not a raw copy of an active WAL database. For MySQL/MariaDB use cPanel or a consistent database export. Backups must remain outside public_html with restricted permissions.

The corporate/company update channel is disabled. Independent code updates use a different product, manifest, marker and private backup directory. Configure WHITE_LABEL_RELEASE_PUBLIC_KEY with the trusted publisher's base64 Ed25519 public key through a secure out-of-band process. No publisher private key, license server, payment service or signing authority is provisioned by this package.

An authorized publisher builds a code-only archive from a clean package using `build-white-label-update.py`; its unsigned descriptor binds product, version, commit, archive SHA-256 and the migration baseline. The publisher signs the exact descriptor bytes with its offline key. Never trust a public key supplied inside an update itself.

```
php artisan white-label:update /private/update.zip /private/release.json /private/release.sig
php artisan white-label:update --rollback
```

Updates reject unsigned/wrong-product/tampered packages, downgrades and differing migration baselines. They stage bounded allowlisted files, preserve `.env`, database, private storage, public entry point and installation-specific rewrite rules, swap complete vendor, run a separate new-code health process and retain protected previous code. Failed health restores previous code. Rollback restores that previous code; it does not undo database migrations and does not silently delete customer data. Existing maintenance sessions and concurrent updates are rejected.

Releases that add/change migrations require a separately backed-up manual staged upgrade: test migrations against a restored database first, enter maintenance and stop cron, deploy the verified package preserving private data and redirects, run additive migrations, test, then resume. If that fails, restore the coordinated prior code AND database backup. Never run destructive down migrations as a generic rollback strategy. Do not accept a code-only update merely by changing a migration fingerprint.

## Commercial licensing

Licensing is a replaceable local contract. The default provider explicitly reports that commercial terms are pending and no commercial grant has been issued. Core operation continues without a licensing service. A final commercial license and customer support/update policy must be approved before selling the product. No new external paid service is required or activated by the package.
