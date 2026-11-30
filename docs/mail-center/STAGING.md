# Mail Center staging

Use an authorized, dedicated HTTPS host or hosting account. Deploy the tested branch commit into its own application directory. Its document root is `public/` or the isolated cPanel `public_html/`. Keep the environment file, database, storage, backups and logs outside that root. Use an empty staging database, a separately generated Laravel key, a host-only session cookie and test-provider accounts. Keep production databases, keys, cookies, DNS and mailbox credentials out of this environment. Use organizational access controls for the staging site while keeping the registered OAuth callbacks usable.

## Bootstrap a fresh staging copy

1. Start with the [staging environment template](staging.env.example). Set the staging HTTPS origin and an absolute path to a dedicated SQLite file under private storage. Check that inherited database settings, including `DB_URL`, cannot select another database. Store the completed environment file with restricted permissions and inject OAuth secrets through the hosting secret configuration.
2. Install the locked PHP and Node dependencies and build the assets. With the staging database path verified and the new file created, run `php artisan key:generate`, `php artisan migrate --force` and `php artisan config:cache`. Use this migration command for a fresh copy. Qualify updates from an existing release on a separate clone using the [file update and explicit schema activation](DATABASE.md).
3. Provision a distinct owner whose inbox and credentials have been authorized for the exercise. Supply `NEXVARY_STAGING_OWNER_EMAIL` and `NEXVARY_STAGING_OWNER_PASSWORD` through the host's one-time secret mechanism. Run the following once from the staging application directory. Remove the injected credentials from the provisioning process afterward and enroll the staging owner in two-factor authentication.

   ```sh
   php artisan tinker --execute='
       abort_unless(app()->environment("staging"), 403);
       $email = getenv("NEXVARY_STAGING_OWNER_EMAIL");
       $password = getenv("NEXVARY_STAGING_OWNER_PASSWORD");
       abort_unless(is_string($email) && filter_var($email, FILTER_VALIDATE_EMAIL), 400);
       abort_unless(is_string($password) && strlen($password) >= 12, 400);
       abort_if(\App\Models\User::query()->where("email", $email)->exists(), 409);
       \App\Models\User::query()->create([
           "name" => "Mail Center Staging Owner",
           "email" => $email,
           "password" => $password,
           "email_verified_at" => now(),
           "is_admin" => true,
           "role" => "owner",
       ]);
   '
   ```

4. Seed exercise data through the owner console using synthetic subjects, a small attachment with known bytes, test drafts and explicit test-only contacts. Set the staging provider identities through Mail accounts. Use the loopback browser fixture for simulated data and visual tests.
5. Run `php scripts/check-mail-staging.php`, `php artisan migrate:status` and `php artisan schedule:list`. Verify `/health` and `/up` over staging HTTPS, sign in through Secure Access and verify the Mail Center appears for the staging owner. The preflight checks the local configuration and prints OAuth configuration status without showing any values. It does not establish provider consent, mailbox connectivity, database isolation or actual delivery.

## Limit external delivery

Set `NEXVARY_MAIL_STAGING_RECIPIENTS` to a comma-separated list of exact, independently approved test addresses. Approve every To, Cc and Bcc destination, including addresses already used in saved drafts and schedules. Include exact aliases only if they were separately approved. An empty or malformed list blocks staging delivery. Mail Center checks the list when the owner confirms and again before the worker contacts a provider. After a change, refresh Laravel's configuration cache for both the web application and scheduler.

For Google Workspace or Gmail and Microsoft 365 or Outlook, use separate staging app registrations and approved test accounts. Register the exact HTTPS callback URLs, such as `https://mail-staging.example.test/secure-control/mail-center/accounts/google/callback` and `https://mail-staging.example.test/secure-control/mail-center/accounts/microsoft/callback`. Adjust the examples to the authorized domain and the deployed admin prefix. Enable Gmail API or the documented Entra delegated Graph permissions, complete consent and use the secret configuration for OAuth credentials. [Provider setup](PROVIDER-SETUP.md)

Use a dedicated mailbox and provider app password for custom SMTP/IMAP. SMTP must use verified TLS on 465 or required STARTTLS on 587. IMAP uses verified TLS on 993. Use the approved staging sender domain for DNS ownership and any applicable SPF, DKIM and DMARC checks. Keep certificate and hostname validation enabled.

Run Laravel's `schedule:run` every minute with the staging directory, PHP runtime, environment and private cache. Mail Center dispatches its stored outbox through this scheduler. A generic queue worker is only needed for other jobs that use an asynchronous queue driver. Confirm the effective allowlist and staged accounts before enabling dispatch.

## Logging, backups and recovery

Keep `APP_DEBUG=false`. Restrict staging log access and retention. Omit request bodies, query strings, authorization headers and cookies from edge logs and traces. OAuth callbacks can contain temporary codes and state in their query strings. Record status, provider, test case, commit and sanitized timestamps in acceptance evidence. Keep message contents and credentials in the designated testing systems.

Before a package exercise, capture the installed version, configuration and an SQLite-consistent backup using the SQLite backup operation or a quiesced database. Keep backups, the matching key and the candidate archive private. Verify the backup on a separate disposable clone. Exercise official package checksums, code update, explicit Mail Center activation and rollback on that clone. Verify the existing site and owner console before and after. Preserve activated tables on code rollback and exercise any data restore separately. [Deployment guidance](DEPLOYMENT.md) · [Update channel](UPDATE-CHANNEL.md) · [Update tests](TESTING.md)

## Required external inputs

Live acceptance requires the authorized HTTPS staging host and isolated database, staging owner access, the approved Gmail or Workspace and Microsoft 365 or Outlook app registrations and mailbox consent, a dedicated SMTP/IMAP test account and DNS-verifiable sending domain, and an approved recipient list. Supply those through the corresponding hosting and provider systems. For each provider record the tested commit, supported actions, delivery and receipt results, delivered headers, attachment SHA-256 comparisons, observed limitations and separate scheduling and cancellation results.
