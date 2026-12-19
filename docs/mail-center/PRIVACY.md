# Mail Center privacy

A sender identity selects its From address from mailboxes linked by the same owner. Its optional Reply-To selects another mailbox linked by that owner. The current identity form supports a display name, separately chosen plain-text signature, locale and active state. Provider aliases need additional provider authorization before they can be selected.

The privacy preview uses the saved draft and the selected identity. It displays the From, Reply-To, recipients, subject, signature, detected links and warnings for explicit NEXVARY references or likely credential assignments. It never loads URLs from the draft. The preview covers plain text and formatted bodies. Its automated checks depend on recognizable credential and identifier patterns. Provider transport headers and delivery are outside the current preview; raw delivered headers need a received or sent message.

Mail Center pages use the existing owner-only middleware and a no-referrer policy. Private fields use application-key encryption at rest. Mail Center does not store plaintext provider credentials in browser responses and does not connect to third-party AI or load external images.


Disable an account before disconnecting it. The owner confirms removal and enters their current password. Local credentials, cached inbox rows, linked sender identities and queued delivery records are removed. Google grant revocation is requested when a token is available. The application reports unconfirmed revocation and leaves the provider account unchanged when permission removal must be completed in the provider portal.

The owner preview shows submitted body text and lists recognized remote image references as text. The preview masks values matching labeled credentials or common personal identifier fields in Arabic and English. Detection depends on field labels and is advisory. Review the draft and remove sensitive values before queueing. The saved draft remains the source for the actual message. Confirmation is tied to the reviewed draft, sender address, signature and attachment set. If any changes before queueing, refresh the preview and confirm again.

Use **Mail accounts → Download my data** and confirm your password to download an NDJSON export. It includes account metadata, sender identities, draft text and attachments, cached inbox summaries, contacts and templates from the current owner. Credentials, cursors, provider message identifiers and outbox payloads are excluded. The plaintext file contains private correspondence. Store it securely. The final `complete` record distinguishes a finished download from a truncated stream.

## Formatted email

The composer saves plain text, Markdown or rich text. The rich editor pastes text only. The server rebuilds saved rich HTML from allowed tags and attributes and applies the same allowlist after rendering Markdown with CommonMark. The only preserved CSS property is text alignment with fixed values. Images, external styles and executable content are discarded. URLs in outbound links must be HTTP(S) and without embedded credentials. The owner preview renders formatted content with inactive links. Detected secrets and personal identifiers in formatted text cause the preview to use redacted text. Signatures remain plain text and are escaped in HTML. Changing the body format invalidates the previous delivery confirmation.

Gmail and SMTP receive mail with both plain and HTML MIME parts. Microsoft Graph accepts the selected format. Postmark receives a text body and an optional HTML body. Provider-side handling must be verified with authorized staging mailboxes.

## Inbox search

Search combines sender, subject and synchronized preview text with account, read state and inclusive UTC date filters. The browser submits terms in a request body. Pagination uses an opaque key. The server keeps the latest criteria encrypted in the owner session, usable for 15 minutes. Clearing the search removes those criteria. Searching reads up to 1,000 candidates in the chosen order, with a visible notice if it reaches the limit. It does not query a provider or create a plaintext index.

## Replying and forwarding

Reply and Reply all create editable drafts. Reply-To takes precedence when present. Reply all uses the original To and Cc, removes duplicates and linked owner addresses, and leaves Bcc empty. Ambiguous or unsupported recipient headers prevent automatic recipient selection. From a cached summary, Reply can use a valid saved sender address with an empty message body.

Forward creates a draft with no recipient and includes the readable original text. Choose whether to copy the listed attachments. The operation checks each selected file and the combined 2 MiB limit before storing the draft. When a selected file cannot be checked or copied, open the original and choose the files again. A reply with usable message identifiers stores its references encrypted and binds them to the delivery confirmation. Gmail receives its thread ID only from the linked source mailbox with a matching reply subject. Microsoft Graph and SMTP receive standard MIME reply headers. Live OAuth mailbox behavior requires staging verification.
