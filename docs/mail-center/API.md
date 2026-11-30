# Mail Center web routes

Routes use the configured admin prefix, followed by `/mail-center`. They use Laravel session authentication and CSRF protection. The owner gate and private response headers apply throughout.

| Method and path | Behavior |
| --- | --- |
| `GET /` | List private draft summaries and show the composer. |
| `POST /drafts`, `GET /drafts/{id}`, `PUT /drafts/{id}`, `DELETE /drafts/{id}` | Create, open, update, or delete a scoped draft. |
| `POST /drafts/{id}/attachments`, `GET /drafts/{id}/attachments/{attachment}`, `DELETE /drafts/{id}/attachments/{attachment}` | Save eligible files with content-based checks, download a scoped file, or remove it. |
| `GET /setup`, `POST /setup` | Display activation status and apply the exact additive Mail Center migrations after owner password confirmation. |
| `GET /accounts` | Show connected mailboxes and configured providers without credentials. |
| `PATCH /accounts/{id}/enabled`, `POST /accounts/{id}/default` | Enable or disable an owned account and select an eligible enabled account as the owner’s default. |
| `DELETE /accounts/{id}` | Remove a disabled owner account after recent password confirmation and prevent removal while a delivery is in progress. |
| `POST /accounts/custom` | Validate TLS and authentication for both custom endpoints, then save encrypted credentials after owner password confirmation. |
| `POST /accounts/{provider}/connect` | Begin OAuth with password confirmation, PKCE and single-use state. |
| `GET /accounts/{provider}/callback` | Validate the flow and connect a verified account. |
| `GET /identities`, `POST /identities`, `PUT /identities/{id}`, `DELETE /identities/{id}` | Manage sender identities tied to owner-linked addresses. |
| `GET /drafts/{id}/privacy` | Read privacy details for a saved draft and active sender identity. |
| `GET /outbox`, `POST /outbox/{draft}`, `DELETE /outbox/{delivery}` | List owner-confirmed messages, queue or schedule a private snapshot, and cancel queued delivery. |
| `GET /library/{kind}`, `POST /library/{kind}`, `PUT /library/{kind}/{item}`, `DELETE /library/{kind}/{item}` | Manage the owner’s contact or template library. |
| `GET /library/contacts/export`, `POST /library/contacts/import` | Export CSV with spreadsheet-safe text and import capped, validated contact rows. |
| `GET /statistics` | Show owner-only inbox and outbox counts, seven-day incoming history and known provider account status. |
| `GET /domains`, `POST /domains` | Render and run validated MX/SPF/DKIM/DMARC lookup and DNS ownership challenge. |
| `GET /inbox/messages/{id}` | Read a scoped message with text body and provider-returned headers when available. |
| `GET /inbox`, `POST /inbox/{account}/sync` | List persisted inbox summaries or refresh the latest summaries from a linked inbox. |

The implemented OAuth providers are Google and Microsoft. Inbox import supports both OAuth providers and configured IMAP mailboxes. The inbox endpoints never accept a remote URL from the browser. Adapters use fixed official HTTPS origins and never download resources referenced in message previews.
