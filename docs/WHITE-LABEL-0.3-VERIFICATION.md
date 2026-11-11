# Independent platform 0.3.0-dev — reliability verification

Branch: feature/white-label-commercial-v1. Review: PR #63. No main merge, corporate channel change or live deployment.

## Implemented

- Separate opt-in daily authorizations for network assessments, connected-provider measurements and OSV disclosure. A durable once-per-task/origin/calendar-day queue processes one task per cron tick, revalidates scope/consent/connections, cancels obsolete work and records failures without claiming clean results. Search Console uses the property explicitly selected by a successful manual sync. Network jobs never enable sensitive probes automatically.
- Persistent per-attempt mail history, atomic claiming, bounded retries/backoff and owner-confirmed retries. Uncertain interrupted deliveries are never blindly resent. Logging/array mail transports are not falsely marked sent; real SMTP setup is required. SMTP acceptance is not inbox receipt or exactly-once delivery.
- Measured security index with visible coverage and equal weights. Unknown and stale observations are not passed. Dependency evidence is bound to composer.lock; unverified backup readiness remains unknown.
- Minimized repeated-404 and rejected-upload signals without raw paths, query secrets, rejected filenames or file contents. Thresholds generate review warnings, not confirmed-attack claims. Original corporate behavior remains opt-out via independent mode.
- Paginated alert, delivery, attempt, scheduled-check and signal histories; local cron heartbeats and shorter stale lock expiry. The customer operations guide describes consent, quotas, retry ambiguity, recovery and retention.

## Validation before Actions

- Full local PHP suite: 144 passing tests / 22,289 assertions.
- Pint, TypeScript, ESLint, Composer strict validation and production build passed. The existing large admin bundle warning remains.
- New tests cover defaults/no network, scope/consent revocation, task deduplication, failed-provider outcomes, exact dependency request boundaries, mail backoff/attempt caps, interrupted legacy delivery, explicit retry authorization, log-mailer rejection, unknown/stale health evidence, minimized 404/upload telemetry and history pagination.
- Browser scenarios now exercise persistence/revocation of the three schedule flags. They run serially against one shared installation to avoid shared-settings races. MySQL, clean installer, signed code update/rollback, browser/accessibility and full corporate regression Actions evidence will be linked on the PR.

## Operational limits

Development edition. Real Google/Cloudflare/PageSpeed/SMTP accounts and quotas remain unverified; HTTP/mail test fixtures do not establish live provider behavior. Cloudflare remains read-only. Webhook delivery and a commercial licensing service are not configured. No private keys or commercial grant are generated. Network and mail checks run only after explicit customer configuration/consent. Schema additions require the documented coordinated backup/migration procedure when upgrading an earlier installation; signed code-only updates correctly reject differing migration baselines. Normal retention remains 30 days for traffic and 90 days for provider/security histories. Review the SMTP retry caveats before enabling delivery.

## Changed files

- `.github/workflows/white-label.yml`
- `app/Http/Controllers/BrandingController.php`
- `app/Http/Controllers/WhiteLabelMonitoringController.php`
- `app/Http/Controllers/WhiteLabelSecurityController.php`
- `app/Http/Controllers/WhiteLabelSystemController.php`
- `app/Http/Middleware/WhiteLabelTraffic.php`
- `app/Services/WhiteLabel/DependencyAdvisories.php`
- `app/Services/WhiteLabel/GoogleSearchConsole.php`
- `app/Services/WhiteLabel/MonitoringSettings.php`
- `app/Services/WhiteLabel/ScheduledOperations.php`
- `app/Services/WhiteLabel/SecurityAlerts.php`
- `app/Services/WhiteLabel/SecurityHealthAssessment.php`
- `app/Services/WhiteLabel/SystemHealth.php`
- `database/migrations/2026_11_11_130000_add_delivery_retry_and_scheduled_runs.php`
- `docs/WHITE-LABEL-0.3-VERIFICATION.md`
- `docs/WHITE-LABEL-COMMERCIAL-PROGRESS.md`
- `docs/WHITE-LABEL-OPERATIONS.md`
- `playwright.white-label.config.ts`
- `resources/views/white-label/monitoring.blade.php`
- `resources/views/white-label/pagination.blade.php`
- `resources/views/white-label/security.blade.php`
- `resources/views/white-label/system.blade.php`
- `routes/console.php`
- `routes/white-label.php`
- `tests/Feature/WhiteLabelDeliveryRetryTest.php`
- `tests/Feature/WhiteLabelHealthAssessmentTest.php`
- `tests/Feature/WhiteLabelMonitoringTest.php`
- `tests/Feature/WhiteLabelSchedulingTest.php`
- `tests/white-label/branding.spec.ts`
