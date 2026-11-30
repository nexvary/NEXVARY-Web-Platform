# Mail Center testing

Run `php artisan test` with the automated test environment and the repository's local dependencies. The module feature tests use disposable SQLite data and mocked HTTP responses. They cover draft authorization, OAuth linking and token refresh, encrypted fields, sender identity ownership, privacy warnings, inbox import and deduplication, and separate schema activation.

Use the repository's existing loopback HTTPS browser fixture with `NEXVARY_VISUAL_TESTS=1`. Run `npx playwright test tests/visual/mail-center-drafts.spec.ts tests/visual/admin-shell.spec.ts` for desktop and mobile Chromium checks. Build the frontend before running real browser tests.

For the daily workflow test, set `NEXVARY_VISUAL_TESTS=1 NEXVARY_VISUAL_MAIL_PROVIDER=1` when seeding with `php scripts/prepare-admin-visual-fixture.php`, starting `scripts/audit-router.php` through the PHP development server, and running Playwright. Use a disposable SQLite database and the loopback HTTPS proxy with `PLAYWRIGHT_BASE_URL=https://localhost:8443`. In the desktop and Android Chromium projects, the test reads and downloads a Gmail fixture, checks the downloaded bytes, verifies reply-all recipients and confirms an edited forward before running the scheduled dispatch command with the simulated provider. It then checks the updated read state and the Archive destination. The fixture intercepts outbound HTTP client calls and uses no live provider credentials.

Run `php scripts/test-update-artifact.php update.zip baseline-cpanel.zip previous-version` with a verified previous cPanel bundle to test a split-root upgrade, scoped schema activation and rollback. This command takes a disposable copy of the installation and never requests production access.

Live provider validation needs authorized test mailboxes and external app registrations. Mock results do not establish live provider compatibility.


The custom transport smoke fixture runs inside a disposable network-isolated container. It covers SMTP submission over implicit TLS (465) and mandatory STARTTLS (587), suppression of plaintext credentials, DNS sender proof, Bcc privacy and MIME attachment delivery. The IMAP fixture covers authenticated TLS, certificate-hostname validation, read-only EXAMINE, UIDVALIDITY, bounded literal FETCH, sender, subject, timestamp, read state and plain-text message detail. Generate a disposable certificate with SMTP and IMAP test names, configure PHP to trust only that fixture certificate, run `tests/Fixtures/mail_transport_fixture.py` in the same container, then run `NEXVARY_MAIL_TRANSPORT_TESTS=1 php tests/Fixtures/mail-transport-integration.php`. The standalone fixture is separate from the production DNS safety checks, which have their own unit suite.

## Acceptance matrix

Run `npm run mail:acceptance` from the repository root with Python 3.10 or newer. The check compares the matrix against the engineering mission, checks local evidence targets and anchors, validates HTTPS evidence URL syntax, and checks both published acceptance rates. After reviewing a criterion and recording its evidence, run `npm run mail:acceptance -- --write-rates` to update the two summary rows. The check supports all six statuses listed in the mission. Only VERIFIED counts toward acceptance. A successful check validates the matrix structure. Feature tests, review and live-provider evidence determine each criterion's status.
