# Mail Center threat model

| Threat | Current containment | Release verification still required |
| --- | --- | --- |
| Horizontal access to mailbox or draft data | Owner-scoped queries, provider IDs mapped to local records, protected route middleware | Full review as new modules ship |
| OAuth replay, provider substitution or token leakage | Expiring state, S256 PKCE, session lock, fixed hosts, encrypted values and narrowly mapped responses | Authorized live provider flows and revocation |
| Active incoming content | Imported subjects and summaries are treated as text | Full HTML display isolation and private attachments |
| SSRF through third-party mail settings | OAuth adapters use fixed official HTTPS origins. Custom account probes require global DNS, pin the connection IP and verify TLS for the original hostname. | Keep the same controls for custom send and sync |
| Duplicate or unauthorized outbound mail | Owner confirms dispatch, durable draft uniqueness, before-send claim and bounded Retry-After | Live tests, complete quota enforcement and delivery events |
| Release-induced schema changes | File-only upgrade and separately authorized additive activation | Full final schema, upgrade and rollback compatibility |

See [acceptance evidence](ACCEPTANCE-MATRIX.md) for current verification.
