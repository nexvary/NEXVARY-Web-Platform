# Admin navigation, language availability and complete building frame

This release repairs the deployed Blade public path and the Inertia administrative shell. It does not replace the approved `hero-cctv-r2-*` image assets.

## Changes

- All administrative pages share a fixed, grouped sidebar on desktop. Below 1024px a modal navigation drawer provides keyboard dismissal and focus restoration. Logical CSS properties put the sidebar on the right in Arabic. Long data tables retain their own scrolling containers.
- Navigation and prominent administrative headings/actions use local Microsoft Fluent UI System Icons Color assets. Their MIT license is included at `public/assets/admin/icons/LICENSE.txt`. Source: https://github.com/microsoft/fluentui-system-icons . Decorative images have empty alternative text beside visible labels.
- The hero image uses `object-fit: contain`. On desktop, the complete scene occupies the right three quarters of an integrated hero and the copy sits alongside it over a fading backdrop; there is no fixed image-height cap or centered postcard. On smaller screens, the full-width scene precedes the copy for readability. The building and flag are not covered by the copy. No camera, person, building or seal pixels are regenerated.
- English remains the default URL; Arabic retains `?lang=ar`. Turkish, Russian, German, Italian and Spanish have shipped JSON translation catalogs and `?lang=` URLs. Public language selection is independent of cookies and prior administrator sessions. Navigation and contact submissions preserve the selected language.
- Language management reports coverage of `lang/public-source.json`, not editable percentages from the database. Toggles update the public picker, reciprocal hreflang and the single existing sitemap. English/Arabic remain enabled to preserve established URLs. Disabled additional language URLs redirect temporarily to the English page.
- The five new catalogs cover public core pages and configured development showcases. Owner-authored portfolio prose has no translation fields: cards explicitly identify it as English, and those detail pages advertise only their existing English/Arabic variants. They do not claim five additional translated variants. New editorial translations still warrant a native speaker's review; completeness checks do not certify linguistic quality.

## Validation

- Feature tests validate seven-language unique metadata, self-canonical URLs, reciprocal sitemap entries, session independence, actual translation rendering, retained internal-link language and localized contact validation.
- Browser checks authenticate normally into an isolated QA database. They test sidebar links, selected section, local icon loading, mobile modal dismissal/focus, RTL, horizontal overflow, accessibility and public language switching. Screenshots are written into the CI evidence artifact.
- Both the Release Gate and final unpacked cPanel artifact execute the browser checks. Test users exist only in disposable QA databases. The opted-in CLI fixture is outside the runtime/package inputs; production auth is not modified.

## Installation and rollback

After all required CI and packaged runtime checks pass, publish the approved GitHub update release and install it under Website updates / Check for updates. The existing installer verifies the archive, backs up managed files and runs its health check. The database, uploads and application key remain intact. The same screen offers Restore previous release. Retain the previous backup until checking the public homepage, languages, contact form and administrator navigation in both desktop and mobile browsers.

Deployment is complete only after the installed version and live behavior have been verified. A green build alone is not deployment evidence.

## Security dependency reconciliation (2026-11-04)

The release gate subsequently reported nine newly published advisories in four locked Symfony dependencies. Composer updated only `http-foundation` (8.1.10), `http-kernel`, `routing` and `serializer` (8.1.6) to patched 8.1.11 versions. No advisory exclusions or audit bypasses were added. The authoritative fixes are linked from the Composer advisory output; for example https://github.com/symfony/symfony/security/advisories/GHSA-wg5q-m2ww-f3c9 identifies 8.1.11 as patched. An affected dependency is not proof of exploitability or compromise of this Laravel application.

The existing narrow-viewport test was also updated to explicitly select a language after opening the new seven-language disclosure. It still asserts the resulting page language and URL, instead of treating opening the picker as an immediate language change.

## Desktop hero regression correction

The first full-frame implementation capped the image height at 760px and put copy below it, shrinking the photograph on wide monitors. The correction restores an integrated desktop composition without regenerating the approved asset. Browser checks now measure the actual painted image width (not just its CSS box), require the copy to remain within the desktop scene, and verify all seven locales at 1920px.

Release Gate now probes the cached Chromium executable before refreshing OS packages. Missing dependencies still trigger installation and a second mandatory launch probe; the full UI test suite always runs. The dependency step is bounded to five minutes. This avoids redundant apt work on already-ready hosted runners without skipping browser checks.

The daylight-r3 hero retains the approved scene and CCTV composition while switching exterior artificial lamps off and removing their warm light pools/reflections. The original cctv-r2 assets remain available for rollback. Responsive AVIF, WebP and JPEG variants use new URLs to avoid stale cached images.
