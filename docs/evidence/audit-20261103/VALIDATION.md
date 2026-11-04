# Final verification evidence

No production deployment was performed. All results below are actual measurements, not target scores.

## GitHub and exact source

- Runtime/test source: `0a7ab5f00feb93cd01611706c5622b6ab3ba0102`.
- Full CI: https://github.com/nexvary/NEXVARY-Web-Platform/actions/runs/41701252336 — **success**.
- Full evidence artifact: https://github.com/nexvary/NEXVARY-Web-Platform/actions/runs/41701252336/artifacts/13263991027 (30-day retention).
- Microsoft Edge source: `5e1efd1cebf7d29769704d9c410c41bbf93c50da`. Only an Edge test config/workflow was added above the runtime source; no application files changed.
- Edge CI: https://github.com/nexvary/NEXVARY-Web-Platform/actions/runs/41701557003 — **success**, 15/15 checks.
- Edge artifact: https://github.com/nexvary/NEXVARY-Web-Platform/actions/runs/41701557003/artifacts/13263089099.
- PR: https://github.com/nexvary/NEXVARY-Web-Platform/pull/48.
- Branch: `fix/verified-website-audit-20261103`, base `refine/premium-multicolor-20261030` at `031f7c952b8da2aeb7f60c027ddcb7082634fb22`.

## Completed checks

| Check | Result |
|---|---|
| Composer install, npm ci, production build, TypeScript, project manifest, source security gate | Passed |
| PHP tests | 41 passed; 1,046 assertions; zero errors, failures or skips |
| Raw HTTP/SEO crawl of isolated build | 40 documents; zero invariant failures or duplicate metadata groups |
| Apache HTTP and HTTPS origin/path/query redirect fixtures | 8/8 passed |
| Desktop Chromium, Android Chromium, desktop Firefox, iPhone WebKit | 60/60 passed |
| Actual Microsoft Edge on Linux | 15/15 passed |
| Accessibility | Axe WCAG 2 A/AA and WCAG 2.1 AA assertions passed in the browser matrix |
| Composer security audit | 2 advisories before → 0 after; zero abandoned packages |
| npm audit | 3 high-severity package findings before → 0 high after; 6 moderate development-chain findings remain |
| Production-only vendor and cached runtime | composer --no-dev, view:cache, route:cache and HTTP smoke checks passed |
| cPanel ZIP | Built in CI; every manifest entry checked against SHA-256; 7,956 entries; dev=false |

Before crawl includes 42 production documents; the isolated migrated database includes 40. The difference is the two EN/AR Nexvary Panel URLs, whose production database row and uploaded screenshots were deliberately not copied. The shared DB-backed project template has a separate seeded regression test; Panel's four production screenshots returned 200. Do not treat the different document counts as two deleted pages. Production database and uploads are excluded from the update.

WebKit produced 13 screenshot-tool CSP warnings in each locale, recorded separately in the artifact. They originate from Playwright's screenshot synchronization stylesheet, not page code. Only that exact message during capture is classified as tooling; all other console and page errors remain test failures. CSP was not bypassed or relaxed on the website.

## Lighthouse before/after

Environment: GitHub Ubuntu 24.04, PHP 8.4, Node 24, Chromium, Lighthouse 12.8.2. Default mobile simulated throttling and desktop preset. Both runs use the production frontend build. Before is the actual public Namecheap site; after is a loopback Apache HTTPS proxy to the isolated PHP runtime, with a short-lived local test certificate. INP field data is not available.

| Measurement | Before production mobile | After isolated mobile | Before production desktop | After isolated desktop |
|---|---:|---:|---:|---:|
| Performance | 99 | 95 | 100 | 100 |
| Accessibility | 100 | 100 | 100 | 100 |
| Best Practices | 100 | 100 | 100 | 100 |
| SEO | 100 | 100 | 100 | 100 |
| LCP | 1.959 s | 2.853 s | 0.532 s | 0.763 s |
| FCP | 0.879 s | 1.433 s | 0.244 s | 0.378 s |
| CLS | 0 | 0 | 0 | 0 |
| TBT | 0 ms | 0 ms | 0 ms | 0 ms |
| Server response / lab TTFB component | 141 ms | 11 ms | 141 ms | 10 ms |
| INP | Unmeasured | Unmeasured | Unmeasured | Unmeasured |

The isolated mobile LCP misses the 2.5 s target; this is explicitly unresolved as a production-after measurement. These environments are not interchangeable: production serves Brotli-compressed HTML/CSS, while the local TLS fixture does not compress text. The exact same 960px AVIF image was requested in both runs. CSS transferred about 5.2 KB on production versus 21.0 KB in the fixture; HTML about 6.3 KB versus 22.6 KB. Lighthouse flags about 31 KiB potential text-compression savings in the fixture and none in production. These measured differences explain an environment limitation and do not prove either a production regression or improvement. Approved CSS and all corporate image bytes are unchanged. Re-measure production after authorized deployment; the existing production mobile LCP already meets 2.5 s.

The update adds immutable caching for fingerprinted assets and a compression fallback, but no new production speed gain is claimed before deployment. Lighthouse SEO is page-specific; site-wide metadata duplication was checked independently.

## Remaining verification and rollout

- Explicit owner deployment approval and cPanel access are still required. No live files, credentials, database rows or uploads were changed.
- Back up affected files, vendor and route/config caches; compare actual current cPanel .htaccess before extraction. Replace vendor as a unit, preserve .env, APP_KEY, database, storage/uploads, front controller and old fingerprinted assets.
- Verify real hosting's www and HTTP redirects after deployment; cPanel's host-level Force HTTPS rule can precede .htaccess and may require alignment to avoid an extra hop.
- Submit/inspect Sitemap in Google Search Console and check stale results. No indexing action occurred here.
- Measure post-deployment mobile LCP and collect field INP. Native Android/iPhone hardware and a complete origin TLS/cipher audit were not performed.
- Six moderate npm development-tool advisories remain. No forced major/downgrade was applied.
