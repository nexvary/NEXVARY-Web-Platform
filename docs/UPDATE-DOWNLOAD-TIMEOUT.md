# Shared-hosting release download timeout

## Confirmed incident

The owner-provided Laravel log records a download failure at server timestamp `2026-11-04 13:46:40`: cURL error 28 after 30,001 ms, with 17,734,848 of 22,049,983 bytes received. The active updater applied its 30-second metadata request timeout to the full binary asset transfer. This failed before `CpanelReleaseInstaller::install()` was called. Historical missing-key errors in the same file are from September and are not evidence for this incident; do not regenerate the application key.

## Fix and safeguards

Manifest checks retain their short timeout. Every asset/allowed-CDN hop uses a separate 180-second download timeout, configurable with `NEXVARY_UPDATE_DOWNLOAD_TIMEOUT`, bounded to 30–300 seconds. Connection timeout, allowed hosts, redirect limit, byte limits, SHA256 verification, protected files and rollback remain enforced. No automatic repeated install attempt is introduced. Network exceptions get a safe pre-install message; signed URLs and credentials remain in protected server logs only. Failed partial archives are removed.

## One-time bootstrap for the already installed updater

The current installed updater must be corrected once before it can fetch this repair. In cPanel File Manager, back up `/home/nexvrpqn/nexvary_app/app/Support/ReleaseUpdater.php` outside `public_html`. Do not edit environment credentials or encryption keys.

In its `download()` method, change only:

```php
$request = $this->request($url)->replaceHeaders(['Accept' => 'application/octet-stream']);
```

to:

```php
$request = $this->request($url)->timeout(180)->replaceHeaders(['Accept' => 'application/octet-stream']);
```

Keep the backup until verification. Then install the newly verified release using the owner Updates page. Check the installed version and public home page, camera artwork, removed caption and header fax. Do not claim deployment success from release publication alone. If the old 30-second error persists, inspect the new protected log and PHP opcode-cache refresh behavior rather than repeatedly attempting installation. If a different error occurs, investigate that specific error before further changes.

The installer enters maintenance only after download, staging and backup preparation. This particular download error does not require manually deleting a maintenance marker or restoring a release. Revert the one-line bootstrap from its backup if needed before another attempt.

## Regression checks

Tests distinguish the 30-second manifest budget from the 180-second asset budget across the GitHub-to-CDN redirect, bound misconfigured transfer budgets, and simulate a partial network download through the authenticated install route. The latter verifies a safe response, partial-file cleanup and unchanged release/maintenance state. CI also validates the exact cPanel/update ZIP.
