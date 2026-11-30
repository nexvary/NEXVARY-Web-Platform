# Mail Center Standalone deployment

The dedicated Montreal staging app uses isolated PHP 8.4.28 FPM, Nginx, an external one-minute timer and private SQLite. Its current app and provider acceptance are tracked in [Live acceptance](LIVE-ACCEPTANCE.md). Coordinate a separate deployment root with Work before enabling Standalone on the server.

## Build and sign

1. In a fresh checkout of the tested standalone SHA, run `npm ci`, `npm run build`, and `composer install --no-dev --prefer-dist --optimize-autoloader` with PHP 8.4 and SQLite, OpenSSL and ZIP extensions. Keep the engineering and signing workspace private.
2. Generate or provision a dedicated RSA signing key of at least 3072 bits. Export the **public** key to `channel-public.pem`. Keep the signing key outside the repository, release package, web runtime and updater container.
3. From the clean checkout, run:

   ```sh
   python3 scripts/build-mail-update.py /private/mail-release \
     --version 2.0.0 --minimum-version 2.0.0 \
     --notes /private/release-notes.txt --signing-key /private/mail-signing.pem
   ```

4. The standalone channel serves `mail-update-manifest.json` and `NEXVARY-Mail-update.zip` from a dedicated read-only HTTPS origin or operator-provisioned local directory. Publish the two files as one channel snapshot. The pinned key verifies the exact manifest bytes. The signed manifest binds the archive hash, per-file inventory, edition, source commit, supported PHP range and migration fingerprint. The Website channel has its own manifest format and publication workflow.
5. Copy `worker.php`, `scheduler.php`, the public key, production `vendor/`, `app/Support/ReleaseArchive.php` and `app/MailCenter/Release/` into a private, administrator-owned agent directory preserving their relative PHP paths. The updater and FPM mount this directory read-only. Agent protocol changes require a separately reviewed bootstrap update.

## Bootstrap an isolated copy

1. Build the [runtime image](../../deploy/mail-center/Dockerfile) or qualify the actual PHP 8.4.28 image against the same extensions. The [Compose file](../../deploy/mail-center/compose.yaml) describes the split between UID 12001 (updater) and UID 12002 (FPM). Both use group 12000. Give the host Nginx worker read/traverse access to the candidate's public files through the dedicated group. Keep the non-secret FPM pool file readable by the container UID (mode 0644). The FPM service binds only to loopback. It receives no Docker socket or privilege escalation.
2. Choose a fresh host directory, such as `/srv/nexvary-mail/standalone`. Use the identical absolute path as `MAIL_HOST_ROOT` and `MAIL_RUNTIME_ROOT` so Nginx and FPM agree on the absolute release path. Fill the [private environment template](../../deploy/mail-center/standalone.env.example) with that deployment path, distinct key, HTTPS origin, isolated test credentials and allowlist.
3. On the host, run `deploy/mail-center/init-layout.sh ROOT PRIVATE_ENV` as the bootstrap administrator. It only accepts an existing empty root. Set `MAIL_AGENT_DIR` and either a dedicated HTTPS `MAIL_CHANNEL` or `MAIL_CHANNEL=/channel` and an operator-controlled `MAIL_CHANNEL_DIR` readable by the updater UID or group. Use an empty directory for the latter Compose mount when fetching over HTTPS.
4. Run `docker compose -f deploy/mail-center/compose.yaml run --rm updater php /opt/mail-agent/worker.php bootstrap` once with the approved signed package. It verifies and creates the first release, caches config, performs fresh migrations and checks SQLite and the app. Provision the owner and enroll MFA using the existing [Staging](STAGING.md) procedure. The bootstrap is for a fresh database. Coordinate preservation of existing encrypted data and the original key with Work if importing Montreal staging data.
5. Start the FPM and updater services. Set the existing approved Nginx HTTPS server's root to `ROOT/current/public`, retain the certificate and renewal setup, and adapt the [location snippet](../../deploy/mail-center/nginx-location.conf) to the assigned loopback port. The real release path lets FPM load new code without Nginx or Docker control from the updater. Keep Nginx's open-file cache disabled for the release pointer. Validate and reload Nginx during the coordinated bootstrap only.
6. Point the one-minute timer at `docker compose -f /absolute/compose.yaml exec -T fpm php /opt/mail-agent/scheduler.php` with the Compose environment pinned. This stable launcher takes the same shared lock as FPM and resolves the active release every time. Point the existing health monitor at `/health` and qualify the scheduler heartbeat. Run `collect-host.py ROOT --certificate FULLCHAIN` once a minute with the actual scheduler and renewal timer names. Only that host collector needs read access to host service states and the **public** certificate.
7. From the owner console, open **Updates**, check for a signed release, and choose **Install update** after confirming the release notes and password. **Restore previous release** uses the live DB and becomes available only when the prior release declares the same migration fingerprint.

## Failure handling and SQLite recovery

The updater verifies and stages packages without blocking requests. During the switch it holds an exclusive lock over web requests, sync and the scheduler. It takes an integrity-checked SQLite snapshot and writes a recovery journal before executing the candidate. Unsuccessful operations restore the quiesced snapshot and previous release while requests remain blocked. A restarted agent replays recovery before accepting later requests. Commissioning must verify that all Mail Center scheduler processes use the wrapper and all HTTP requests enter through the guarded FPM. Keep independent DB writers out of this instance.

An additive schema release includes `--additive-migrations --from-schema SHA256`, is qualified on an independent restore, and preserves all existing migration files. Code-only rollback across a schema change is refused. Owner-initiated rollback keeps current Mail Center data and delivery records. The agent does not restore an older point-in-time backup after live processing has resumed.

The five most recent SQLite backups are mode 0600 in `ROOT/backups`. Mail account credentials, drafts and attachment content use the application key and SQLite. Keep the original `APP_KEY` in the approved secret store alongside recovery metadata. Host config, Nginx, certificates, timer definitions and the application key are outside the release payload. For independent restore, copy a selected backup into a private disposable instance using the matching key and a network-disabled runtime. Run `PRAGMA integrity_check`, `php artisan mail-center:release-health`, and verify synthetic accounts, drafts, attachment digests and delivery states. Recovering a live instance from an older SQLite backup requires downtime and reconciliation of provider delivery outcomes before resuming the scheduler.
