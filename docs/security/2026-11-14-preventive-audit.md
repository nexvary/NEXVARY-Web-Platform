# Preventive security review — 14 November 2026

Release: 1.0.709. Production baseline: v1.0.708, source commit `f3deabfbc8fbfec7106bc8c9c7bdd1bbeef1499d`. The default branch is older than the published installation; the release therefore builds on the published source to preserve Arabic typography and owner tools.

## Confirmed findings and fixes

| Finding | Preconditions / impact | Fix and evidence |
|---|---|---|
| Deployment health request followed redirects | A configured/authorized project URL could redirect server requests beyond the domain allowlist | Shared health client rejects credentials and nonstandard ports, blocks redirects, rejects private/reserved and mixed DNS answers, pins the validated address with cURL and disables proxy inheritance. Streaming response is closed after headers. Tests inspect actual request options and deny unsafe targets before transport. |
| Private/internal project publication flag bypass | An incorrect/stale flag or alternate admin publication route could expose restricted project metadata | Public catalog, detail, sitemap, download and update routes all enforce public visibility; alternate publication controls reject restricted projects. |
| Update JSON bypassed distribution controls | A published release could disclose its download URL despite disabled or private distribution | Update manifest requires public visibility, approved project, download distribution and enabled downloads. Positive public-download regression test also passes. |
| Assistant object authorization missing | An authenticated assistant could submit/unpublish another creator's project or submit releases for another project | Submission requires own draft or explicit approval privilege; release creation/submission is scoped to creator/project ownership. Approved projects cannot be resubmitted to silently unpublish them. |
| Secret settings included in administrative props | A signed-in administrative account could receive settings marked `is_secret` | Server excludes secret values before constructing Inertia props. Sentinel regression test confirms non-disclosure. |
| Private app-center cache policy absent | Sensitive authenticated responses had no explicit no-store/noindex policy | App-center receives the existing private cache/index headers. |
| App-center dashboard closure missing capture | Authenticated dashboard request returned HTTP 500 | Explicit capture of approval callback; dashboard request regression passes. |
| Audit verifier rejected valid new events | Hash included microseconds that database timestamps discarded | New events normalize timestamp precision before hashing and storage; test verifies a clean chain then detects deliberate tampering. Old stored events are not rewritten or re-signed; preexisting timestamp-related verification failures require separate forensic review. |
| Laravel dependency advisory | Composer reported a low-severity concurrency task output advisory for locked framework 13.30.1 (GHSA-63hm-g96r-2m2q / CVE-2026-128083) | Framework minimum raised to 13.40, lock updated with minimal dependency changes; resolved framework 13.42.0. Composer audit reports no known advisories after the update. No application-level exploit of this advisory was attempted. |

The authorization/visibility issues were exercised using disposable users and a local test database, not customer data. These findings do not establish a prior compromise. Severity depends on accounts, integration configuration and actual stored data; they are not presented as unauthenticated remote code execution.

## Verification

- Regression tests cover privacy, update delivery, ownership, valid publication/unpublication, secret filtering, cache headers, redirect and DNS defenses, and audit tamper detection.
- Entire production-source PHP suite is required by the release workflow, alongside dependency audits, frontend type/lint checks and production compilation.
- Exact ZIP installation and rollback are required before publication.
- Upgrade/recovery is exercised with the historical v1.0.704 SQLite installer and the current v1.0.708 SQLite/MySQL installer. Customer sentinel data and environment/front-controller hashes must survive.
- The channel is advanced only after all release checks succeed and only from the expected 1.0.708 source. The GitHub contents SHA provides an optimistic concurrency check.
- Public read-only checks returned 403 for `/.env` and `/.git/HEAD`, and 404 for `/composer.json`, `/storage/logs/laravel.log`, `/setup-nexvary.php` on 14 November 2026. HTTP redirects to HTTPS; CSP, HSTS and protected session-cookie flags were present.

## Scope limits

No cPanel, DNS-provider, registrar, production database, OS/WAF or production log credentials were available. Server compromise, account recovery/MFA, historical secret exposure, backup restorability on the actual host, and live installation of this release remain unverified. Tests are not a claim of complete security. The user performs the final installation from the existing owner update page.
