# Nexvary Inc — verified website audit, 3 November 2026

Status: source repairs implemented; full CI and Microsoft Edge verification passed. Production has NOT been modified. Deployment requires explicit owner approval after the final checks.

## Source and recovery point

- Audited source base: `refine/premium-multicolor-20261030`, commit `031f7c952b8da2aeb7f60c027ddcb7082634fb22`.
- `main`: `32f59d0f48e6864e8ac1c9bc6c04f70f809aa769`, predating the approved corporate design. All 46 branch entries and 47 PR records available at inspection were reviewed as inventories; no unrelated PR was merged.
- PR #42 retains the design refinements above PR #41. Audit PR: https://github.com/nexvary/NEXVARY-Web-Platform/pull/48, based on the design branch to avoid replacing production with old main.
- Local recovery branch: `backup/pre-audit-20261103`; exact base SHA above is durable in GitHub. This is a source restore point, not a new cPanel filesystem/database backup. No cPanel session or credentials were available or used in this task.
- Stack: Laravel 13, PHP/Blade public pages, Vite 8, TypeScript/React for application/admin screens, Composer/npm lockfiles. Public homepage only loads the 0.50 KB public JavaScript entry; the roughly 955 KB React admin bundle is not loaded by the public Blade layout.
- Existing cPanel split layout: `nexvary_app` and sibling `public_html`. Existing workflows package releases; this repair does not call deployment webhooks or installers. Historical production notes describe an allowlisted overlay, so no claim that the entire deployment equals any Git branch is warranted.
- Current homepage CSS/JS filenames match the audited design build. Byte-level parity evidence is in `source-parity.json`. This establishes sampled asset parity, not server-side source equivalence.

## Method and before evidence

Sequential read-only curl crawl, fresh requests without cookies, HTML parser and XML parser. Followed sitemap URLs and discovered same-origin EN/AR links. 42 documents were checked: 21 paths in two languages, including nine project pages. All returned 200, all had one H1, all images had an alt attribute. Decorative empty alt is intentional. No internal page returned an error in this discovered surface. All eight unique same-origin image/CSS assets extracted from the raw HTML also returned 200 (`production-asset-status.json`), including all four NEXVARY Panel screenshots. This cannot rule out unpublished/unlinked database rows or every historical URL.

`before-crawl.json` contains URLs, metadata, canonical, alternates, structured data, links, status and timing. TTFB from this workspace includes its egress proxy and is not an origin-server benchmark. `robots.txt` and sitemap both returned 200 and sitemap XML parsed. Robots permits public pages and excludes the admin prefix and health endpoint. Existing EN/AR canonical and page-level alternate tags were correct on the fresh-session sample.

| URL | Issue | Severity | Root cause | Implemented fix | Verification |
|---|---|---|---|---|---|
| https://www.nexvary.com/ | 200 duplicate origin | High | No canonical-host rule in committed public .htaccess | Host-scoped permanent redirect to https://nexvary.com | Actual production HTTP evidence before; Apache HTTP/TLS regression after; production pending |
| http://www.nexvary.com/ | 301 to HTTPS www, then 200 | Medium | Hosting HTTPS redirect retains www | Direct canonical-origin rule, preserve path/query | Apache and post-deployment four-origin test |
| /services and other public paths without lang | Same URL changes language after Arabic session | High | SetLocale falls back to session even for indexable public pages | Public language is ar only for explicit lang=ar; otherwise en | Reproduced with curl cookie jar; session regression |
| Public ?lang=en aliases | 21 redundant link destinations | Medium | Language switch generated an alias for each English page | Link to bare English URL; 301 legacy aliases | Redirect and language-switch regression |
| /safescan and ?lang=ar | Identical English title | Medium | Title was a constant | Localized Arabic title | Metadata regression and raw crawl |
| /our-work/{slug}, nine public products | Nine title pairs repeated across languages | Medium | Shared product title suffix | Keep real product names, localize Arabic corporate suffix | Sitemap and bilingual crawl |
| /our-work/audio-shield, /tower-guard, /safescan, /nexvary-panel, Arabic variants | Four repeated description pairs | Medium | DB-backed projects use same summary for both locales | Arabic contextual description from actual project name/platform; no new capability claims | Seeded-project tests and crawl |
| /sitemap.xml | English-only loc entries, no XML alternates | Low | Generator emits one URL per path | EN/AR self-canonical URLs and reciprocal en/ar/x-default alternates, deduplicate and validate slugs | XML parse; every URL requested and checked |
| Public pages | Twitter card only specified card type | Low | Relied on OG fallback | Explicit localized title, description, image and alt | Regression checks |
| Public project JSON-LD | Arabic schema URL pointed at English | Low | Hardcoded base project URL | Match localized canonical; declare inLanguage | Raw HTML verification |
| /site.webmanifest | application/octet-stream | Low | MIME type absent | Explicit application/manifest+json mapping | Apache fixture; hosting after approval |
| Fingerprinted CSS/JS | Only seven-day cache on sampled CSS | Low | No immutable hashed asset rule | One-year immutable caching only for hashed JS/CSS | Apache/config review; hosting after approval |
| Composer lockfile | High HTTP Foundation and medium Mime advisories | High | Pinned Symfony v8.1.6 | Resolver-generated v8.1.10 and compatible polyfills; production-only vendor included | Composer audit: 2 advisories → 0; full regression required |
| npm lockfile | Three high-severity package findings plus six moderate | High for dependency hygiene; runtime impact varies | Vulnerable pinned Vite/source-map-js/Zod versions | Compatible npm updates, no forced major downgrade | npm audit: high 3 → 0; moderate 6 remain |

Within each language there were zero repeated titles or descriptions in the 42-document crawl. The 10 title groups and 4 description groups are cross-language pairs, not evidence that every page shares a homepage title. The fixes address those real template translation gaps without rewriting unique metadata unnecessarily. The original link graph also exposed 63 distinct EN/AR/explicit-English URL destinations for only 42 canonical language documents: switching to English generated `?lang=en` aliases. The switch now links directly to the canonical English path; legacy explicit-English requests receive a permanent 301 that preserves other query parameters. This removes a real source of redundant crawl work and can explain RankForge reaching its 50-URL limit.

## Security and design

Production homepage already returns nonce-based CSP, HSTS, nosniff, frame denial, referrer and permissions policies. No speculative CSP tightening was applied. A request advertising compression confirmed existing Brotli on the public CSS (5,001 transferred bytes for 20,726 uncompressed bytes); the added DEFLATE rule is only a fallback, not a claimed new production speed gain. Sampled source does not load third-party public scripts or remote fonts. Source security gate passed; it is a baseline pattern scan, not proof that no secret can exist anywhere in history.

Limited defensive requests: composer.json and storage log return 404; .git/config and corporate asset directory return 403; unknown page returns real 404. The first .env request returned an intermediary 503; a later ordinary request returned 403, confirming access denial on that check. No secret content was retrieved or recorded. HTTPS requests succeeded with normal certificate verification through the workspace proxy; a complete origin TLS/cipher assessment has not been performed.

Contact POST retains server validation, CSRF and rate limiting. No message was submitted to production. No accounts, database rows, settings, credentials or uploads were changed. Full contact behavior and admin workflows use existing isolated tests.

No approved imagery, seal, CSS design, navigation, content sections or language directions were removed. Manual keyboard testing on the live Arabic homepage confirmed Tab → Skip to content → Enter → next Tab focuses the content action, skipping header navigation. Source heading sequences were reviewed for level jumps (`source-heading-sequences.json`); public templates follow H1/H2/H3 without skipped levels. Sampled image/CSS asset links contained no HTTP mixed-content URLs. Actual production EN and AR browser inspection confirmed the approved entrance/flag/seal presentation. This task makes metadata/configuration changes, with browser regression to detect visual/function regressions. Native Android and iPhone hardware are not claimed: Android Chromium and iPhone WebKit are emulated, desktop Chromium/Firefox and actual Microsoft Edge are CI browsers.

## Search freshness

The public search service returned current homepage previews alongside older www and About previews. This supports stale search-cache observations; it does not establish Google Search Console state or indexing dates. Google-specific inspection, sitemap submission and request indexing remain owner actions after deployment. No Google indexing update was performed.

## Deployment

The update ZIP contains only changed PHP/Blade/routes/configuration source, public .htaccess and compiled Vite assets in both required cPanel paths, plus a SHA-256 manifest and deployment/rollback instructions. No .env, database, uploads, setup script or front controller is included. The complete production-only vendor tree is included because two Composer runtime packages required security fixes; deployment must back up and replace vendor as a coherent unit. No online Composer installation on hosting is required. Existing build assets must be retained for rollback and in-flight requests. Use staging with equivalent LiteSpeed/Apache behavior first, then take a current affected-file backup before authorized production extraction.

Remaining: approve and deploy, validate the four origins and redirects on real hosting, clear/rebuild Laravel caches, inspect production against the updated sitemap, and use Search Console. Six moderate npm advisories are a single minimatch development-tool dependency chain; forced audit fix proposes an incompatible ESLint downgrade and was rejected as an engineering choice. They are not six independent deployed application exploits. INP needs field/interaction data; Lighthouse lab TBT does not establish INP.

Composer audit initially found a high-severity Symfony HTTP Foundation advisory and a medium-severity Mime advisory. An isolated Composer resolver updated both from v8.1.6 to v8.1.10 and four compatible polyfills. Its resulting lockfile was applied unchanged. The repaired audit returns zero advisories and zero abandoned packages (`composer-before.json`, `composer-after.json`). This proves the repaired lock, not the uninspected installed production vendor.

A known historical `/de/solutions/` search-result URL currently redirects once to `/de/solutions` and then returns a genuine 404. No old page content is served there. Restoring a German service page is outside this bilingual repair; no blanket redirect of unknown pages to the homepage was introduced.

The first full browser matrix passed all 48 Chromium/Android/Firefox checks but failed 12 WebKit checks in an HTTP-only fixture. Retained traces show WebKit upgrading `http://127.0.0.1:8000` asset requests to HTTPS under the production CSP, causing TLS handshake errors and an unstyled page. The fixture was corrected to a loopback HTTPS reverse proxy; production CSP and all approved CSS/images remain untouched. The fixture uses a short-lived self-signed local certificate with a test-context certificate exception. This exception is confined to isolated browser QA and is not evidence about production TLS quality.

After HTTPS correction, 58/60 browser checks passed. The two remaining tests had completed all UI/axe assertions and failed only on 13 repeated WebKit console warnings apiece. Inspection of the installed Playwright `inPagePrepareForScreenshots` implementation confirmed it injects an inline `body {}` synchronization stylesheet before screenshots. The test harness now records that exact WebKit warning only during screenshot capture in separate tooling artifacts, while retaining every other error and all identical CSP warnings outside capture. Production CSP is not relaxed and no CSS is changed.

Final CI, Composer audit, browser results and actual mobile/desktop Lighthouse measurements are recorded in `VALIDATION.md` when available. Comparing production-before with an isolated CI-after build is not proof of post-deployment performance improvement. Lighthouse SEO is a single-page check and does not invalidate the independently confirmed site-wide metadata duplication.
