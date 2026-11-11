# Nexvary corporate site operations

The corporate site now shares the tested SEO, structured data, source integrity, access policy, minimized traffic analytics, alert delivery, provider integrations and consented scheduled checks used by independent installations. Public branding remains corporate. `WHITE_LABEL_ENABLED` must remain false; never enable it to access these tools.

## Update from the owner dashboard

Release 1.0.705 supports the historical v2 updater. Open Updates, check for updates and install the code release. Reload Updates and select **Back up and initialize features**; confirm the owner password when requested. This second, explicit action enters maintenance, creates a protected database backup and creates only the six additive module migrations. It never changes pre-existing customer tables. SQLite backup uses VACUUM INTO; MySQL/MariaDB requires mysqldump or mariadb-dump and transactional InnoDB tables. If backup cannot be created, initialization stops before changing the schema. Partial module schemas are refused for recovery review. Backups remain in protected storage, never under public_html. Code rollback does not drop the added module tables or roll back customer data.

## Existing cPanel deployment

1. Back up the full deployment, database and customer uploads. Keep the existing `.env`, APP_KEY, database credentials, uploads and account records.
2. Use the **NEXVARY-cPanel-Ready** corporate bundle, never the independent WhiteLabel package. Apply code/assets using the established split layout (`nexvary_app` outside `public_html`). Do not run `setup-nexvary.php` on an existing site and do not publish that installer when upgrading.
3. With the existing production environment, run `php artisan migrate --force` and `php artisan optimize:clear` from `nexvary_app`. All new tools require their database tables; they remain unavailable until migrations finish.
4. `NEXVARY_SITE_TOOLS=true` is the default. Existing verified owner accounts with administrative access see the six new menu links; structured data is linked from SEO. Other administrators/editors receive 403. No account is automatically promoted and no credentials are reset.
5. Confirm the home/about pages retain Nexvary branding, existing native sections remain accessible, and the owner can open SEO, Security Center, Traffic & Alerts, Integrations, Site Assessment and System Health. Roll back code and restore the coordinated database backup if verification fails.

## Scope and consent

Corporate origin is fixed to `https://nexvary.com`; saved independent brand settings cannot change it. SEO audits render the registered corporate pages and enabled translations locally, preserving request/locale state. Network scans still require a successfully verified domain challenge and explicit consent. The challenge is not a bypass for DNS/public-address validation.

Analytics, traffic detection, network/provider/dependency schedules are off until explicitly enabled. Enabling analytics adds the minimized-data/DNT notice to the corporate footer. Country headers are trusted only from configured verified proxies. Configure `WHITE_LABEL_COUNTRY_PROXIES` according to the actual deployment; untrusted country headers do not become evidence.

Keep Laravel's scheduler running once per minute. The existing `white-label:maintenance`, `white-label:seo-audit`, `white-label:scan-tick` and `white-label:scheduled-checks` command names are retained for compatibility and now support the corporate deployment. `white-label:access-recover` revokes access policies from the deployment CLI. Source baseline acceptance remains an explicit CLI action: `php artisan white-label:integrity-baseline CORPORATE-RELEASE-ID --accept` after verifying the deployed code.

Google OAuth, Search Console, PageSpeed, Cloudflare and SMTP require real installation credentials. Never infer successful live operation from fixture tests. Cloudflare visibility is read-only; application country restrictions are not an edge WAF. SMTP success means transport acceptance, not inbox delivery. Unknown or expired security evidence remains unknown.

Structured data saves additional truthful page content and safely encoded JSON-LD on the selected corporate page/language. The existing corporate Organization/WebSite schema remains intact. Identity editing and independent signed-update/install channels stay isolated; the corporate updater remains the existing Nexvary updater.

## Verification

`CorporateSiteToolsTest` covers native identity and origin, all seven panels, role restrictions/disabled mode, real corporate SEO pages/translations with no network, visible escaped schema, domain challenge, consented scheduling, minimized/DNT-aware analytics, blocking and CLI recovery. Browser tests verify both corporate and independent modes in English/Arabic, desktop/mobile, including the expanded corporate owner menu and all operational panels.


## Additional owners and silver mesh presentation

In **Users / Owners & administrators**, an existing owner may create another owner or administrator with a unique email and a separate password (12–128 characters). Creation requires the acting owner's current password and an explicit attestation that the supplied email belongs to the trusted person. The new account is marked verified by that attestation; no email delivery is implied. Full owners can manage accounts and updates. Creation is rate limited and audited without passwords. Existing self-demotion and last-owner protections remain. No database migration is needed.

Internal corporate pages and administration use a static, decorative silver/cyan SVG mesh and silver card frames. The public homepage does **not** load the mesh stylesheet or receive the opt-in class, in every locale. Its images, sections, existing CSS and content are unchanged. The texture has no scripts, motion or pointer-capturing overlays.


## Arabic typography

Internal Arabic pages and owner administration use self-hosted Noto Kufi Arabic for body/UI text and Layla Diwani for semantic headings h1–h6. Diwani is a single regular weight; no synthetic bold is applied. Heading line height allows the calligraphic strokes to fit. Latin glyphs use fallback fonts through Arabic-only unicode ranges. Font sources and original OFL notices are retained in public/assets/fonts. There are no external font CDN requests. The homepage does not load the typography stylesheet, in either language.
