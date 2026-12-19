# Mail Center security

The module requires a verified, authenticated account with the Owner role and admin access. Drafts, accounts, identities and the inbox are scoped to their owner or owner-linked account. Sensitive account and message fields use Laravel encrypted casts. Private responses use no-store and no-referrer, and the module requests encrypted Inertia browser history.

OAuth flows use fixed HTTPS endpoints, S256 PKCE, session-bound per-provider state, password confirmation and a finite validity window. Server-side requests disallow redirects. Refresh attempts use an account lock and verify that the encrypted database value still matches before replacing it. The UI returns only allowlisted account and message summary fields.

Mail content is rendered as text. Attachments have an allowlisted detected MIME type, bounded size, encrypted contents, and authenticated download as binary data. Navigation and forms use the existing route protections. Draft text and signature fields are omitted from flashed validation inputs. The approved release requires further review of approved mail transports, delivery, attachments, webhooks, retention and AI before those surfaces are enabled.
