# Mail Center testing

Run `php artisan test` with the automated test environment and the repository's local dependencies. The module feature tests use disposable SQLite data and mocked HTTP responses. They cover draft authorization, OAuth linking and token refresh, encrypted fields, sender identity ownership, privacy warnings, inbox import and deduplication, and separate schema activation.

Use the repository's existing loopback HTTPS browser fixture with `NEXVARY_VISUAL_TESTS=1`. Run `npx playwright test tests/visual/mail-center-drafts.spec.ts tests/visual/admin-shell.spec.ts` for desktop and mobile Chromium checks. Build the frontend before running real browser tests.

Run `php scripts/test-update-artifact.php update.zip baseline-cpanel.zip previous-version` with a verified previous cPanel bundle to test a split-root upgrade, scoped schema activation and rollback. This command takes a disposable copy of the installation and never requests production access.

Live provider validation needs authorized test mailboxes and external app registrations. Mock results do not establish live provider compatibility.


The custom transport smoke fixture uses two loopback TLS servers inside a disposable network-isolated container. It tests successful SMTP AUTH and IMAP LOGIN, certificate-hostname validation and bad credentials. The same fixture exercises read-only IMAP EXAMINE, UIDVALIDITY, literal FETCH, sender, subject, timestamp and read state. Generate a disposable certificate with SMTP and IMAP test names, configure PHP to trust only that fixture certificate, run `tests/Fixtures/mail_transport_fixture.py` in the same container, then run `NEXVARY_MAIL_TRANSPORT_TESTS=1 php tests/Fixtures/mail-transport-integration.php`. The standalone fixture is separate from the production DNS safety checks, which have their own unit suite.
