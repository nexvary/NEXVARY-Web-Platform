# Standalone 2.1 engineering checkpoint

Continue from the remote head of `codex/nexvary-mail-center-integration-2.1`. The recovered integration head was `982aa059cfb76d08043da29ea059b51c1787e110`. The published 2.0.1 source established by the earlier Montreal cycle is `cf0ad3b8d257450410ad0cb7d64f74139ee13cb1`. The integration runs and source are on the [branch history](https://github.com/nexvary/NEXVARY-Web-Platform/commits/codex/nexvary-mail-center-integration-2.1). Drafts [#80](https://github.com/nexvary/NEXVARY-Web-Platform/pull/80), [#81](https://github.com/nexvary/NEXVARY-Web-Platform/pull/81), [#82](https://github.com/nexvary/NEXVARY-Web-Platform/pull/82) and [#83](https://github.com/nexvary/NEXVARY-Web-Platform/pull/83) track the original workstreams.

| Area | Implemented | Remaining work |
| --- | --- | --- |
| Professional Templates | The 100 distinct bilingual catalog entries cover all 13 approved categories. Search, filter, favorites, duplicates, rich and plain editing, owner-scoped JSON portability and desktop/mobile preview use the normal authoring flow. | Actual Gmail, Outlook, Apple Mail and Thunderbird rendering. The catalog copies are editable HTML, and each mailbox has configurable letter, card and banner layouts, local logo and seal, type and color. Revision-aware autosave is available on saved records. |
| Privacy Center | Owner-selected sender and authorized Reply-To, per-mailbox default identity, cross-account and sensitive-field checks, separate PNG cleaning by consent and summary of available provider headers. | Live alias and delivered-header checks. Gmail verified SendAs addresses, JPEG metadata and Office package properties are covered by automated fixtures. Other alias APIs and PDF metadata remain outside the implemented scope. |
| Confidential Mail | Manual composer link issuance with minutes/hours/days, optional password, sanitized rich text, encrypted attachment snapshot, recipient view, identifier-only access audit and revocation. | Live link-only delivery; separately shared one-time code and matching recipient address, private reader appearance and opt-in retention have local tests. Recipient authentication independently of the shared credentials and verified custom domains remain open. |
| Edition and rollout | Independent switches run through the owner console and are tested in all eight combinations. Additive upgrade and independent backup restoration passed in the lab. | Qualify the completed runtime with approved external mailboxes and rehearse the separate Bootstrap Agent replacement from the tested scheduler source. |

## Evidence and external prerequisites

- Start with the [V1 matrix](V1-ACCEPTANCE-MATRIX.md#standalone-21-engineering-evidence) and [original acceptance matrix](ACCEPTANCE-MATRIX.md). Their status reflects evidence per criterion. `npm run mail:acceptance` validates all 913 IDs, proof links and rates.
- The [integration evidence](MODULES-INTEGRATION.md) separates SQLite and provider simulations, actual local TLS sockets, hosted browser automation and actual mail providers.
- The actual-provider gate requires a dedicated staging HTTPS owner console, approved test mailboxes and exact recipient allowlist. Google OAuth and Entra delegated consent require their approved staging apps. SMTP/IMAP requires an approved host, mailbox credentials and verified sending domain. Record redacted delivered headers, attachment digests and send/receive, reply, forward, folder and scheduling behavior. [Live plan](LIVE-ACCEPTANCE.md)
- The current standalone update format and isolation are exercised with the deployed 2.0.1 source and an engineering-only pin. Its test manifest is unsuitable for the production channel. The engineering ZIP contains no signer or protected environment. [Isolated upgrade evidence](STANDALONE-ACCEPTANCE.md#isolated-standalone-21-upgrade)

## Work signing and owner installation

1. Finish the remaining feature and provider gates on a pinned source commit. Build the application with the locked npm and Composer dependencies. Use the matching 2.0.1 schema fingerprint and append-only migration approval.
2. In the authorized signing environment, use the existing `scripts/build-mail-update.py` Standalone procedure with the permanent RSA-4096 key and approved release notes. Verify the manifest against the installed public key, the ZIP SHA-256, every inventory digest, the Standalone edition and the tested source SHA. The existing Website release workflow does not publish the Standalone channel. [Deployment procedure](STANDALONE-DEPLOYMENT.md#build-and-sign)
3. Review the Bootstrap Agent separately. Its scheduler change is outside the application ZIP. Verify that one scheduler runs, the runtime lock survives and accepted or ambiguous delivery rows are preserved. [Scheduler lock test](../../tests/standalone/scheduler-lock.py)
4. After the owner authorizes publication, serve the signed manifest and archive together on the existing Standalone channel. In the owner console, open **Updates**, select **Check for updates**, inspect 2.1.0 and its notes, then select **Install update** and confirm the password when prompted. Verify the installed version, history, health and scheduler.
5. The 2.0.1 → 2.1.0 confidential migration changes the schema fingerprint. The panel disables code-only rollback across that boundary. Keep the protected pre-install snapshot and original application key. Prove the backup separately with the network disabled. A live restore requires downtime and reconciliation of provider deliveries before the scheduler resumes. [Retention and rollback](STANDALONE-DEPLOYMENT.md)

## Rich editor regression checkpoint

The full-contenteditable selection included the rendered boundary after Tiptap's heading when the Arabic catalog copy was replaced. The scenario now selects the text within the heading, still checks the exact Arabic selection and exercises Bold, preview, save, autosave, export, import and opening in the composer. Desktop and Android Chromium passed against the isolated HTTPS fixture. Firefox and WebKit are covered by the branch's Standalone add-on verification job.

### Professional Templates

The catalog now supplies 13 editable category layouts and exposes block styling in the rich editor. The server preserves allowlisted treatments and generates fixed inline email styles. The 37-test catalog, delivery, formatter and module regression and both Chromium viewports passed. See [Templates acceptance](TEMPLATES-ACCEPTANCE.md#category-specific-layouts).

### Privacy Center

Qualified a separate, consented PDF metadata copy through qpdf 12.3.2 in the isolated runtime. Signature, encryption and incremental-revision refusals and unchanged page content were exercised. The existing JPEG, PNG and Office paths pass their regressions. The PDF runtime, actual delivered headers and unsupported provider alias authorization remain part of the handoff. See [Privacy acceptance](PRIVACY-ACCEPTANCE.md#pdf-document-metadata).

### Confidential Mail

Recipient sign-in uses a separate Google OAuth client and short-lived message-bound proof. Approved custom reader domains require an owner-scoped TXT challenge and are restricted to the reader and attachment endpoints. Tests cover unauthorized accounts, callback replay, host mismatch, duplicate openings and domain removal. The existing eight switch combinations and recipient notice behavior remain covered. See [Confidential acceptance](CONFIDENTIAL-ACCEPTANCE.md#verified-recipient-and-custom-reader-domains).

### Candidate and external handoff

The branch's Standalone verification builds an unsigned 2.1.0 candidate and exports the independent scheduler launcher. The approved signer can sign the exact candidate without rebuilding it. Use the [Work handoff](STANDALONE-DEPLOYMENT.md#work-handoff-for-210) to validate and deploy each component after authorization. The scheduler fixture verifies single-instance admission, update and recovery deferral, task failure and heartbeat behavior. The 913 original rows and V1-11 remain evidence-gated. Production readiness requires the provider, client rendering and coordinated Montreal checks.
