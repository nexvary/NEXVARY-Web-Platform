# Nexvary production recovery and main reconciliation

Review: https://github.com/nexvary/NEXVARY-Web-Platform/pull/49
Runtime implementation commit: `ddbe16774c1683c6fba41b9d9f48ff83e870377b`. Final QA fixture commit: `dfee3c602525f35b57479204920a472b02eb5682` (runtime bytes unchanged).
The initial audit was read-only. Production was subsequently deployed successfully at `dfee3c602525f35b57479204920a472b02eb5682` on 2026-11-04T03:50:22Z. Server-side verification checked 7,957 payload hashes; protected inputs were unchanged. The temporary cron was removed. A fresh live crawl passed 42 documents, all HTTP 200, with zero reported issues. [Live deployment evidence](evidence/production-reconciliation/deployment-live-20261104.json). No PR merge, Search Console submission or live contact-form POST occurred.

## Source of truth

The live HTML uses the corporate Blade layout, not the Inertia home component. The published page has `body.nc-site`, the building `<picture>`, corporate seal, corporate CSS `corporate-CAxwW31k.css` and public JS `public-B1aQRXOB.js`. The same asset names are reproduced by the reconciled source build. Production layout text and the existing approved branch match these markers; `main` previously had the older `nx-page` Blade layout, and its React home also contained an older visual design.

`bootstrap/app.php` loads `routes/public-seo.php` after `routes/web.php`; those public routes return `resources/views/public/*.blade.php`. Each page declares title, description and base canonical; `resources/views/public/layout.blade.php` renders exactly one set of metadata and language alternates. Public routes do not combine `@inertiaHead` with the Blade head. Inertia remains for administration and other existing workflows. The obsolete duplicate public Inertia route declarations were removed from web.php. There is one Sitemap route, in public-seo.php, and one dynamic Robots route in web.php; no conflicting static files were created.

The previous verified audit PR #48 targeted `refine/premium-multicolor-20261030`, not main. This PR preserves its approved design and fixes while reconciling them into main. It includes those existing commits rather than reconstructing images or redesigning the site. Historical evidence under docs/evidence/audit-20261103 is explicitly previous-run evidence, not proof of this run.

Public EN URLs have no language parameter. AR uses `?lang=ar`; language selection is URL-driven and independent of prior session locale. Canonical, hreflang, OG URL, JSON-LD and bilingual Sitemap follow that mapping. Legacy `?lang=en` aliases redirect permanently while retaining tracking parameters. Private/admin language preferences continue to use sessions.

## Newly observed production findings

The current raw crawl contains 42 documents (21 paths in EN/AR), with 14 duplicate groups: 10 titles and 4 descriptions, all between language variants. These are confirmed metadata duplication, not proof that the visible pages have identical content. Every crawled live page had one title, one description, one canonical and one H1. No duplicate head elements were observed.

| Finding | Classification | Result |
|---|---|---|
| HTTPS www returns 200 alongside non-www | Confirmed Production Issue | Apache canonical 301 rules included; real cPanel/LiteSpeed post-deploy behavior still requires verification |
| HTTP www goes to HTTPS www first | Confirmed Production Issue | Rules target final non-www HTTPS; host-level Force HTTPS may precede application rules |
| Arabic SafeScan/project titles and four DB-project descriptions duplicate EN | Confirmed Production Issue | Localized metadata; no invented product capabilities |
| Public language follows session; English switch creates alias URLs | Confirmed Production Issue in reviewed source/previous HTTP evidence | Deterministic public URL language and legacy alias redirect retained; no authenticated live-session mutation attempted |
| Sitemap only lists EN in old deployed implementation | Confirmed Production Issue | EN/AR URLs with reciprocal alternates retained |
| index_public_pages disabled but HTML still says index | Repository-Only Issue, configuration-dependent | Shared indexing policy now controls HTML, Robots and Sitemap; live disabled state not exercised |
| Old main source and approved production differ | Confirmed source/release mismatch | Approved corporate design reconciled into main |
| Cached Google titles/snippets | Historical Google Index / Unverified | No Search Console access or indexing submission; not classified as a present-page defect |
| RankForge reports all pages duplicate | Scanner False Positive candidate only | Current raw HTML does not support universal duplication; original scanner output/video not parsed in this run |

All current evidence is under `docs/evidence/production-reconciliation`. Raw current production and extracted-package crawls are separate. The isolated fresh database contains 40 public documents; production's extra Nexvary Panel record supplies the other EN/AR pair. The dynamic database-project template is covered by a separate PHP regression test. No production database or private project files were copied.

## New code and release controls

- Shared `PublicIndexing` policy: disabled indexing gives `noindex,nofollow` HTML, disallow-all Robots and an empty valid Sitemap. Enabled Robots also excludes private root URLs (not just their subpaths).
- Runtime-only packaging allowlist: excludes `.env`, local SQLite databases, cached config/routes, sessions, logs, uploads, previous archives and audit artifacts. Existing `.env`, APP_KEY, DB and uploads are preserved by update instructions.
- Fresh-installer APP_URL is fixed to the canonical domain instead of deriving it from an untrusted Host header.
- `verify-cpanel-artifact.py` validates the actual ZIP, production-only vendor, Vite manifest assets in both split roots, and byte equality of approved corporate CSS and all corporate image files.
- The cPanel workflow installs the extracted ZIP, verifies the setup file deletes itself, crawls it, and runs desktop/Android browser QA through local TLS with production CSP intact. Its artifact upload failure is fatal.
- The complete audit workflow now runs for the recovery branch and main pull requests. The full Release Gate can run on PR opened/reopened and release-candidate labels. ESLint has a working flat configuration for JavaScript; TypeScript is checked by tsc.

## Locally completed verification

| Check | Observed outcome |
|---|---|
| PHP 8.4.26 / Composer install and strict manifest validation | Pass |
| PHP tests | 43 passed, 1,065 assertions |
| PHP formatting | Pass after aligning existing formatting |
| Composer audit | Zero advisories, zero abandoned packages |
| TypeScript, ESLint, manifest check, baseline security/secret scan | Pass |
| Vite production build | Pass; warning about large admin/Inertia application chunk remains |
| Production-only Composer installation | Pass |
| Actual full cPanel ZIP integrity/runtime/design validation | 8,116 file entries verified |
| Extracted ZIP installation | Pass; one-time setup file deleted itself |
| Extracted ZIP raw SEO crawl | 40 documents, zero issues |
| Approved CSS | SHA-256 unchanged: a97d3776b49cf20e55f1397b803355661f63bd8c6aab5faa154d43d4688c6b50 |
| Local browser installation | CDN download unavailable here; browser/Lighthouse evidence is collected in GitHub Actions, not invented locally |

## Performance and security interpretation

No CSP or HSTS relaxation was made. Production already supplies strict nonce-based CSP, HSTS and core security headers. The public homepage loads about 20.7 KB of source CSS and 0.5 KB of source JS; the separate ~955 KB admin/Inertia application bundle is not injected into the Blade homepage. Approved picture variants, intrinsic dimensions and AVIF preload remain unchanged.

The inherited audit measured mobile production Performance 99 / SEO, Accessibility and Best Practices 100 / LCP 1.959 s; isolated build Performance 95 / LCP 2.853 s, with desktop scores 100 in both environments. Those are previous measurements under explicitly different compression/TLS fixtures. This run's results must be read from its Actions artifacts; no production-after improvement is claimed. INP field data and real-device tests remain unmeasured. A header check is not a full TLS/cipher security audit.

The current npm lock has six moderate development-chain advisories, zero high or critical. Composer's current lock audit is clean. Neither audit proves what vendor version is presently installed on cPanel. No secrets were printed or included in the runtime ZIP. A limited pattern scan is not a guarantee of absence of every possible secret.

## Deployment and rollback

Do not deploy before explicit owner approval. Review actual cPanel paths and configuration first. The fresh-install ZIP is for an empty/staged sibling layout (`nexvary_app` and `public_html`), and its installer must not be run against an existing production installation. Prefer the safe audit overlay for updating the current site, after a complete account/file/database backup.

1. Back up affected source, public assets, complete vendor tree, `.htaccess`, .env/APP_KEY, DB and storage/uploads outside the web root. Confirm restore access and PHP 8.4+.
2. Stage the exact approved package with a copy of production data kept private. Do not replace production data with the empty test SQLite database. Confirm the document root and front-controller paths.
3. Compare host/LiteSpeed/cPanel Force HTTPS behavior with packaged Apache redirects. Preserve hosting-specific PHP handlers. Verify TLS for www before relying on an HTTPS redirect. Test external services before changing CSP/HSTS; these policies are unchanged here.
4. Replace vendor as a unit (never mix old/new versions), copy only allowlisted update files, and retain old hashed build assets for rollback. Preserve the existing front controller, .env, APP_KEY, DB and uploads.
5. From the real app directory run `php artisan optimize:clear`, `php artisan view:cache`, `php artisan route:cache`. Do not seed, recreate the DB, regenerate APP_KEY or run the fresh installer.
6. Verify all four origins, redirects with path/query retention, EN/AR self-canonicals, XML/Robots MIME types, internal links, CSS/images, RTL/LTR, private login and contact validation. Run the audit crawler on production. Measure mobile/desktop Lighthouse and collect field INP after authorization.
7. If any check fails, restore the exact backed-up source, vendor and Apache rules, clear compiled Laravel caches, rebuild caches for the old source and repeat smoke checks. Restore data only if a separate verified data change warrants it; this release needs no new migrations.

Remaining: actual production rollout, origin-specific redirect verification, current real cPanel settings reconciliation, Search Console historical index review, six moderate dev-tool advisories and field performance data. Production has not changed.

## Current measured evidence

The new audit run 41727362289 passed at ddbe167. Release Gate 41727431456 and Corporate Daylight Verification 41727362259 also passed at that runtime implementation commit. The cPanel-specific TLS test fixture changed in dfee3c6 and its own package run is tracked separately.

| Current audit measurement | Live mobile before | Isolated TLS mobile | Live desktop before | Isolated TLS desktop |
|---|---:|---:|---:|---:|
| Performance | 99 | 95 | 100 | 100 |
| Accessibility / Best Practices / SEO | 100 / 100 / 100 | 100 / 100 / 100 | 100 / 100 / 100 | 100 / 100 / 100 |
| LCP | 1.966 s | 2.856 s | 0.528 s | 0.763 s |
| CLS / TBT | 0 / 0 ms | 0 / 0 ms | 0 / 0 ms | 0 / 0 ms |

An independent corporate UI fixture measured mobile 98, LCP 2.329 s, Accessibility/SEO 100. This demonstrates fixture variability; it is not a production-after measurement. The isolated TLS run lacks production text compression and its LCP remains above 2.5 s. No field INP claim is made.

Current before/after captures for EN desktop and AR Android emulation are byte-identical (SHA-256 evidence included), supporting preservation of the approved visible homepage. That does not prove every possible viewport, page and device is identical. Four freshly downloaded live asset files (corporate CSS, public JS, mobile AVIF and nav seal) also match local source/build bytes.

CI-tested full-package SHA and derived safe-overlay hash/byte-parity evidence are included in the downloadable review archive. The overlay has 7,957 entries, each independently hash-checked and byte-compared with the tested full runtime ZIP. Use the overlay for an approved existing-production update; use the full installer only on empty/staged hosting.

The full audit also passed 60 browser checks and 8 Apache HTTP/TLS redirect fixtures. The code/test changes and release evidence are separate: the evidence-only branch does not change runtime files or package bytes.

## Extracted production ZIP release gate

The exact cPanel artifact at final QA fixture commit `dfee3c602525f35b57479204920a472b02eb5682` passed run https://github.com/nexvary/NEXVARY-Web-Platform/actions/runs/41728524449 . It installed the extracted ZIP, passed a 40-document crawl with zero issues, verified 8,116 file entries and passed 30 browser checks on desktop and Android emulation. Its artifact upload completed successfully.

The delivered full ZIP is downloaded from that successful run (artifact 13276135446), not rebuilt after testing. The delivered safe overlay is derived from its exact payload using the already reviewed allowlist; every overlay payload hash and byte comparison is checked against that CI-tested ZIP. Production credentials, database, sessions, uploads, installer and front controller are excluded from the overlay.

Delivered archive SHA-256 values:
```json
{
  "entries_verified": 7957,
  "matches_ci_tested_full_zip": true,
  "source_run": 41728524449,
  "commit": "dfee3c602525f35b57479204920a472b02eb5682",
  "overlay_sha256": "23ad78854ae555ec7ced5b0a419f52e07f292948e2590559fa04948b6fdf1737",
  "full_zip_sha256": "17a3a741138a6e974fe79baa5afff0c6df233bd437ffabd8fd4beea6d743157c"
}
```


Later deployment supersedes the earlier rollout-pending statements in this historical audit. The full backup is outside the web root with mode 0600. HTTP www retains an additional host-level HTTPS redirect; its final canonical origin is correct. No new post-deployment Lighthouse or field INP measurement is claimed. Runtime main/PR merge status is separate from this cPanel deployment.
