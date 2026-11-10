# Commercial white label engineering checkpoint

Status: development only, NOT v1.0.0 release candidate. No production deployment or main merge authorized by this checkpoint.

## Baseline evidence (2026-11-10)

- Company main: b584503f795498f3941a2a5a439c0f8681891c7c.
- Independent white label: 3b6131d, one commit ahead and four behind main at inspection.
- Isolated commercial baseline combines both histories; legacy URL recovery is preserved.
- Open PRs reviewed: #48 includes separate audit/dependency work; #47 contains Google branding review. Neither is silently merged.
- Main Release Gate succeeded; cPanel Ready Bundle and One-click Update Gate failed. Existing successful publishing does not establish commercial readiness.

## Capability inventory

| Capability | Source evidence | Current status |
|---|---|---|
| Branding, page text, per-page languages | Brand, BrandingController, white-label views | Existing implementation, feature tests passing |
| Owner isolation, upload rejection, company update channel disabled | EnsureBrandOwner, WhiteLabelTest | Tested |
| Neutral cPanel packaging | build-white-label.py | Package built; clean extracted migrations succeed locally |
| SEO Intelligence | LocalSeoAudit, WhiteLabelSeoController | New local rendered-content audit, persisted results, owner-only UI, CLI, tests passing |
| Configuration and source integrity | FileIntegrity, WhiteLabelSecurityController | New read-only security UI and explicit CLI trust baseline, tests passing |
| Arabic/English admin pages, colored SVG | seo/security views | Implemented; browser verification pending CI |
| Search Console, PageSpeed, full schema manager | No integration added | Missing |
| External HTTP crawler, redirect/status checking | No integration added | Missing; local route validation is not HTTP link checking |
| Geographic rules, IP blocking, alert delivery, visitor analytics | No implementation added | Missing |
| Commercial updater, installer wizard, licensing | Existing manual first-owner CLI only | Incomplete |
| Clean upgrade/data preservation, rollback of new schema | Not exercised end to end | Unverified |

## Reuse and licensing decisions

RankForge is actually `nexvary/NEXVARY-SEO-Autopilot.` (trailing dot); the name without the dot returns 404. Reviewed its README, Python project metadata and app/audit.py. It implements a Python/FastAPI/httpx/BeautifulSoup service, not a PHP library. Do not embed that server into the core cPanel package. Its source and credentials are not copied into this distribution. License clearance and a documented, authenticated optional adapter remain required before redistribution or service integration. The local audit uses existing Laravel-rendered pages and does not claim RankForge scoring compatibility.

Reviewed NEXVARY-VScan README (verified-target, capped, non-destructive assessments) and Digital Forensics Workbench README (Windows evidence/signing architecture). No source imported: no compatibility/license conclusion is inferred from a README. Existing platform SecurityAudit is reused for recorded administration activity. The dashboard intentionally does not misclassify all activity as attacks. External WAF/IDS selection and license research remain open; none is bundled or represented as working.

## SEO methodology and limits

Each executed check has equal weight. Overall/category score is round(100 × passed / executed). Performance is null (not measured), never zero or a fabricated metric. Title/description length checks are editorial heuristics, not Google limits or ranking predictions. Duplicate metadata is flagged on later occurrences. Checks include canonical equality, declared translations, H1, viewport, alt attribute presence, Organization JSON syntax/origin, known local routes and explicit indexing preference. Empty alt is accepted for decorative images. Full structured-data semantic validation, HTTP availability, broken external links, robots/sitemap delivery, field/lab performance and actual Google index status are outside this audit.

No caller URL is accepted, no HTML is downloaded, scripts are not executed and DOM parsing uses LIBXML_NONET. Results contain public page URLs and check outcomes only. HTTP runs require the independent owner and are limited to two per minute. A saved result represents its run time; it is not a live metric. CLI: `php artisan white-label:seo-audit`.

## File integrity operating procedure

After verifying trusted source/deployment, run `php artisan white-label:integrity-baseline RELEASE --accept` from the installation CLI. The web UI cannot accept a baseline. Run `php artisan white-label:integrity-check` manually or from cron; exit 0 means no monitored change, exit 1 means unconfigured/changes. Compare reports added, changed and removed PHP files in app/routes/config, retaining the previous baseline. It does not hash .env, uploads, logs, dependencies, views or built assets. A local administrator with database/code access can tamper with the baseline; this is not external attestation or malware detection. Protect database access and retain independent backups. Authorized deployment changes must be reviewed before explicitly accepting a new release. No email or automatic blocking is implemented.

## Validation

- PHP 8.4.27: 92 tests passed, 21,638 assertions.
- Composer strict validation passed; dependency advisory scan returned no advisories.
- npm dependency audit returned zero known vulnerabilities.
- TypeScript check and Vite production build passed; existing approximately 957 kB admin bundle warning remains.
- Extracted production-only ZIP initialized a fresh SQLite database and migrated all tables successfully.
- Playwright desktop/mobile EN/AR tests extended for SEO/security, SVG colors, actual results and accessibility. Local browser launch is blocked by host socket restrictions before page navigation; no local visual verification claimed. GitHub Actions remains required.
- Supported tested PHP runtime is 8.4, matching existing package instructions; PHP 8.3 compatibility has not been established from root metadata alone.

## Release blockers and next work

This checkpoint is not a commercial release. Resolve browser/CI results, add retention and scheduled-job controls, complete authorized integrations, enforceable/recoverable access policies, real alert delivery, analytics/privacy controls, and installer/update/licensing design. Then exercise fresh install, upgrade, backup/rollback and identity/secret isolation across the final package. Do not publish until mandatory gates and the full acceptance criteria pass.
