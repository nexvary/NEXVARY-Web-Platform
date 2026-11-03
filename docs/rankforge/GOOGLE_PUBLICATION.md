# RankForge Google branding — publication review

These additive static pages are prepared for Nexvary review. **They have not been deployed or submitted to Google by this workflow.** The live corporate privacy policy observed at `https://nexvary.com/privacy` describes website/forms, not RankForge Google data. This product-specific supplement addresses the local desktop implementation and proposed Limited Use commitments. Review those company commitments and confirm the contact mailbox before publishing.

Prepared English and Arabic pages:
- `/rankforge/` and `/rankforge/ar/`
- `/rankforge/privacy.html` and `/rankforge/ar/privacy.html`
- `/rankforge/terms.html` and `/rankforge/ar/terms.html`

The corporate home page/navigation, PHP routes, existing global policies, customer databases and hosting settings are unchanged. This respects the existing corporate-home scope. Assets are original approved RankForge material assets; no Google logo or third-party icon pack is redistributed.

## Additive cPanel installation

1. Back up any existing `public_html/rankforge` directory before replacement; this workflow has not verified whether an untracked live directory already exists.
2. Upload only this repository's `public/rankforge/` directory to the document root as `rankforge/`. Do not replace the corporate application, its `.env`, routes, storage or public root.
3. Check each HTTPS URL anonymously in English/Arabic, including assets, canonical URLs and policy links. Confirm response 200 and no authentication wall. If the host prevents directory indexes, configure the dedicated directory index using the host's supported settings; do not weaken the application's global rules.
4. Confirm `nexvary.com` ownership in Search Console using the account associated with the Google Cloud project.
5. Only then enter the product and privacy URLs in OAuth Branding. A GitHub PR or local preview is not a live Google-review URL.

Rebuild content using `python scripts/build-rankforge-pages.py`; verify generated files with `--check`. The six pages are built from the same bilingual source. The prepared package intentionally avoids website analytics, tracking scripts, forms, customer data or live OAuth credentials.

## Current blocker

The available cloud browser returned “Site Unavailable” at Google Cloud Console after one reload. No project, OAuth client, permissions, domain-verification record or verification submission was created. This is an access limitation of the agent environment, not evidence that Google's service is unavailable to the owner.
