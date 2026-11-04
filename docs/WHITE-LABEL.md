# Independent company template

Branch: `feature/white-label-template`. This branch is intentionally **not merged into main** and must not be published to the company update channel.

## Runtime contract

Opt in with `WHITE_LABEL_ENABLED=true`, `WHITE_LABEL_NAME` and `WHITE_LABEL_ORIGIN` in the independent installation's `.env`. With the flag absent/false, the existing company public routes and design remain unchanged.

The independent mode exposes seven company pages: home, company, services, research, contact, privacy and terms. Each has its own editable HTML title, description, heading and text body. English and Arabic are available initially; Turkish, Russian, German, Italian and Spanish become discoverable per page only after the owner saves actual translated content. Custom company images replace the original branded building scene; lettering embedded in raster images is not editable text.

The owner-only `/secure-control/branding` editor controls company name, legal name, tagline, origin, logo/favicon, homepage image, email, phone, fax, address, jurisdiction, social links and public accent/background colors. Text is escaped, color values are restricted to hex, social URLs to HTTPS, and image uploads to validated JPEG/PNG/WebP (4 MB and 6000 px maximum). Uploaded assets use random names and live under private `storage` with a narrowly constrained public image route. Database-backed branding and page prose stay separate from code.

Canonical, hreflang, Open Graph, Twitter metadata, Organization schema, robots and sitemap use the configured independent origin. Company seals, fax, email, social profiles, product showcase and SafeScan are not inherited. New installations are noindex by default until the owner reviews content and enables indexing. Privacy/terms must be written for the actual operator; no company legal claims are copied.

The authentication screen, two-factor title, admin shell, dashboard and passkey display names use the shared brand profile. Account controls, session management, audit and contact inbox remain available. Content/language settings link to the independent editor. Product publishing/deployment modules are excluded from this initial company template.

## Build & installation

1. Run normal Composer and NPM checks on this branch.
2. Build frontend (`npm ci`, `npm run types:check`, `npm run build`).
3. Install production PHP dependencies (`composer install --no-dev --prefer-dist --optimize-autoloader`).
4. Run `python3 scripts/build-white-label.py https://YOUR-COMPANY-DOMAIN`.
5. Use `WhiteLabel-cPanel-Ready.zip` in a **fresh** cPanel account/directory. Follow the enclosed `INSTALL-WHITE-LABEL.txt`.

The archive uses sibling `site_app` and `public_html` roots. It includes only neutral public artwork/admin icons/build assets, a domain-specific Apache redirect configuration, fresh storage directories and an environment example. No existing `.env`, database, account, session, upload or secret is copied. The `white-label:owner` command creates only the first owner with a privately prompted password and refuses to overwrite an existing owner/account. It is not a public web installer.

Every installation needs its own domain/TLS, APP_KEY, database, owner credentials, SMTP and third-party keys. Contact forms save to that installation's database; email delivery is not implied and must be configured and tested separately.

## Updates & rollback

The existing company release updater is intentionally disabled in independent mode at the service boundary as well as in navigation/routes. It must not install company releases that could overwrite the template or reintroduce company branding. A separate product release channel and verified installer compatibility contract are required before automatic updates can be offered for these installations. This branch does not silently expand the existing update trust policy.

For a manual upgrade, back up the database, `.env`, `storage` and previous code/public build. Preserve those installation-specific inputs while replacing code. Run reviewed migrations only after a database backup. Restore the preceding code and matching database backup if a migration must be rolled back. No cross-company data or credentials should ever be used.

## Verification

`WhiteLabelTest` covers both writing directions, neutral rendered HTML, unique metadata, domains, owner permissions, upload storage, escaping, untranslated locale behavior, contact persistence, safe noindex defaults and disabled company updates. Existing company tests run with the flag off.

`White Label Package Gate` builds the independent ZIP, extracts it into a disposable runtime, seeds Atlas Systems (not the original company), and uses Chromium desktop/mobile browser tests for the public pages, accessibility, canonical URLs, login, admin branding and owner editor. Screenshots and the passing ZIP are uploaded as separate Actions artifacts. The QA fixture, logs and runtime data are not packaged.
