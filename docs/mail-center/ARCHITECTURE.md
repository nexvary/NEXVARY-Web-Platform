# NEXVARY Mail Center architecture

## Verified baseline

- GitHub origin is `nexvary/NEXVARY-Web-Platform`. The initial checkout and remote `main` resolve to `7cbe9b74811c9ba2a20436124b768db050dd4f13`, packaged as `v1.0.814`.
- The application uses Laravel 13 and Fortify. Its owner control uses Inertia, React and Vite. Laravel migrations govern schema changes. Local Laravel tests use SQLite.
- The owner console already applies authenticated and verified web middleware, admin checks, audit hooks, request throttling and security headers. Mail Center routes add an owner-only gate.
- Release Gate tests `main`. Publish Verified Update builds and tests the cPanel archive, publishes the GitHub release and writes `update-manifest.json` to `update-channel`. It leaves live installation to the owner.
- The installed v2 upgrade path rejects archives flagged as requiring database migrations and allows a restricted set of application paths. Mail Center schema activation needs a compatible owner-initiated path before release.

## Draft workspace

The draft routes live under the configured administration prefix. A controller validates draft data and scopes queries to the authenticated owner. The `mail_drafts` table uses a foreign key and a composite listing index. Laravel encrypted casts protect the body, subject and addresses. The list returns limited summaries; a separate request reads the selected draft. Private draft fields are kept out of validation session flash, and Inertia encrypts browser history entries for the workspace.

## Provider boundary

Google and Microsoft account linking uses provider-specific adapters with fixed endpoints, session-bound state and PKCE. The owner confirms their password before beginning authorization. The session lock bounds callback reuse. Credentials and addresses use encrypted casts, and the account view loads only mailbox summaries. See [provider setup](PROVIDER-SETUP.md).

Provider adapters should expose their actual capabilities. Account credentials stay on the server in encrypted storage, and provider operations receive an authenticated account context. External endpoints and scopes are provider-specific. Outbound message dispatch, credential changes, synchronization and webhook ingestion require separate transaction and audit boundaries. The browser submits application IDs and never receives provider credentials.

The [acceptance matrix](ACCEPTANCE-MATRIX.md) tracks remaining implementation and evidence.
