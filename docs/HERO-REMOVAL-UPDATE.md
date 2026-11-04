# Corporate hero image update

The foreground visitor in the off-white suit and her handbag are removed from the approved building image. The building, sign, flag, fountain, adjacent man and composition are retained. The edit was produced using the built-in image editor with a removal-only prompt and reviewed visually against the original.

## Delivery

- `hero-clear-{640,960,1536}.{avif,webp,jpg}` supplies all responsive formats.
- New filenames avoid stale long-lived browser/CDN caches.
- Both responsive image preloads and the picture fallback select the same asset family.
- The original asset family remains available for older cached HTML and rollback.
- No authentication, database, layout or updater behavior changes.

## Validation

The existing PHP image-dimension test and cPanel ZIP gate require the new image family. The browser test checks the actually selected hero URL and response for Arabic/English on desktop/mobile and saves screenshots. Release publication follows the existing verified-update pipeline. Installation on production must be observed separately from CI publication.

## Install and rollback

Open `/secure-control/updates`, check for updates, install the verified release, and confirm the owner's password if prompted. Check the home page after installation. Use the same screen to restore the previous release if needed; this is a presentation-only update and needs no database migration.
