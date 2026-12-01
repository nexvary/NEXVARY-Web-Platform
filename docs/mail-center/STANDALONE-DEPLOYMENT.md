# Mail Center Standalone deployment

The Montreal staging hostname serves Mail Center Standalone through isolated PHP 8.4.28 FPM, Nginx, a one-minute systemd timer and private SQLite. See [Montreal commissioning](#montreal-commissioning) and [Live acceptance](LIVE-ACCEPTANCE.md) for server and provider evidence.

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

## Montreal commissioning

The deployed root is `/srv/nexvary-mail/standalone`. The protected Compose configuration is outside the release tree under `/etc/nexvary-mail-standalone`. The read-only agent carries only the pinned public key. The host administrator keeps the permanent RSA-4096 signing key outside all mounts and artifacts. A host-local encrypted PKCS#8 backup was decrypted to its public key and compared with the pin without printing the private key. The encrypted backup and its unlock secret should be exported separately to owner-controlled recovery storage for host-loss recovery.

The [Mail Center HTTPS channel](https://mail-center.nexvary.com/mail-updates/mail-update-manifest.json) is separate from the Website channel. The signing administrator builds with the official script from a CI-qualified commit in a private checkout. Stage the verified manifest and ZIP in a new release directory under the operator-owned channel directory, then atomically switch the channel pointer to that complete directory. Verify both files through HTTPS and read the candidate with the pinned updater before asking an owner to install it. GitHub Actions provides qualification and engineering output. The Montreal signer and publisher are manual administrative operations. An Owner can discover and apply a published update from the panel without SSH.

For key rotation, stop the updater and remove the channel pointer before retiring the old pin. Provision a replacement administrator-held signing key, verify its encrypted recovery copy, and update the read-only agent pin outside the web application. Re-sign the approved candidate, verify it against the new pin, then publish the complete channel snapshot and resume the updater. In a suspected compromise, disable publishing and the updater immediately and reconcile installed releases and fingerprints before restoring service.

The in-process scheduler launcher retains the shared runtime lock until the scheduler finishes and the heartbeat is replaced. Standalone registers foreground callbacks for dispatch and daily pruning. A failed scheduled task leaves the previous heartbeat in place. The launcher lives in the bootstrap agent directory and requires a separately reviewed bootstrap rollout in existing installations.

To verify the launcher locally, run `python3 tests/standalone/scheduler-lock.py` with PHP on the path. The fixture checks the shared lock during execution, update and recovery deferral, failed-task handling and heartbeat permissions. The Mail Center delivery and staging suites cover duplicate prevention with simulated providers.

### Isolated additive recovery

Qualify the signed engineering artifact from a clean, pinned commit. Record the old release directory and the generated SQLite snapshot. After the owner update, verify the new columns and delivery states against the active release. Mount the copied snapshot with the original application key in a network-disabled fixture, and use the recorded **old** release directory to check the old schema and decrypt the original fixtures. Never mount the recovered copy as the current database while dispatchers are active. The owner updater leaves code-only rollback disabled for a changed schema.

Qualify the Bootstrap Agent independently of the application ZIP. Compare the updater, archive verifier and runtime lock contract against the installed agent. Exercise the new scheduler under the existing read-only mount and a network-disabled fixture, and require the heartbeat and unchanged delivery rows. In a recovery operation, stop the old scheduler before activating a replacement and reconcile provider acceptances before enabling dispatch.

### Work handoff for 2.1.0

Use the candidate for the approved SHA from the **Standalone add-on verification** artifact. It contains the unsigned manifest, ZIP, build metadata and separately qualified scheduler launcher. Validate and sign the exact package in the established administrative environment. Use the permanent RSA-4096 signer and its existing pinned public key.

```sh
python3 scripts/sign-mail-update.py /private/standalone-21 \
  --commit "$APPROVED_SHA" --version 2.1.0 \
  --signing-key "$ADMINISTRATIVE_SIGNER" --trusted-public-key "$INSTALLED_PUBLIC_PIN"
```

The signing command compares every file digest and the ZIP hash before signing, then verifies the signature against the supplied pin. Stage only the ZIP and signed manifest on the existing Mail Center channel after approval. Keep the unsigned manifest and the agent files in the engineering artifact.

In a coordinated maintenance window, stop the existing scheduler timer and verify its service is idle. Save the current agent launcher and its digest. Replace only the launcher with the tested `bootstrap-scheduler.php`, preserving the administrator-owned agent directory and permissions. Keep that mount read-only in FPM and the updater. Verify the pin and worker digests against the pre-change recording. Run the launcher in the read-only test copy and check that one invocation owns the scheduler lock, the updater's runtime lock blocks dispatch, and the heartbeat advances only on success. Resume one timer after reconciling accepted and ambiguous delivery records.

The qpdf path requires qpdf 12 in the PHP 8.4.28 FPM runtime. For Google recipient verification, use a separate client with `openid email` and the exact primary HTTPS callback `/confidential/identity/callback`. Provide the client settings through the existing secret mechanism. Strip callback query strings from edge logs. For a custom reader hostname, Work provisions its HTTPS certificate and isolated ingress for `/confidential/read` and `/confidential/attachment`, then includes its hostname in the configured allowlist. The owner verifies the displayed TXT record. Verify the edge refusal for admin and health URLs on that hostname. No application update automatically changes production DNS, ingress, the agent or runtime image.
