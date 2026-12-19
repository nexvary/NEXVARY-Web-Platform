# NEXVARY Mail Center release notes

## Unreleased

- Export selected owner mail data after recent password confirmation, with a documented recovery rehearsal.
- Filter and sort the unified inbox, and browse provider labels and top-level folders for a linked account.
- Follow related cached messages in the same Gmail or Microsoft mailbox.
- Resume Gmail History changes across bounded Inbox updates with an encrypted cursor.
- Resume Microsoft Graph inbox delta pages and apply message removals and read-state changes.
- Download supported attachments from complete IMAP messages below the bounded wire-size limit.
- Show the last successful inbox sync time and a generic failure status for each account.
- Recover interrupted outbox claims into Deferred for owner review, without resending.
- Owner-only inbound attachment downloads for Gmail and Microsoft Graph with MIME and size validation.
- Safe inbound MIME text for complete supported multipart IMAP messages and HTML-only provider bodies.
- Owner-only, encrypted drafts with separate To, CC and BCC fields with Arabic and English controls.
- Account defaults, enable and disable controls, and password-confirmed disconnect with Google grant revocation.
- Gmail and Microsoft linking, access refresh, and recent inbox summary imports.
- Plain-text inbound message reading and provider header viewing, with remote content left unloaded.
- Independent sender identities from linked accounts.
- Postmark transactional send-only accounts with owner-confirmed setup, encrypted tokens and domain proof.
- Open and create Gmail labels and Graph or IMAP folders. Read bounded folder contents with owner-scoped message and attachment access. Graph and IMAP directories include nested folders.
- Mark inbox messages read or unread, update stars, and filter starred inbox messages. Gmail and Graph support confirmed archive, spam and trash moves.
- Owner-scoped reply, reply-all and forward drafts. Replies preserve validated conversation references, and forward can copy explicitly selected supported attachments.
- Bilingual visual rich text and Markdown modes, with server-allowlisted HTML, inactive links in the privacy preview and a readable plain-text alternative for supported transports.
- A persistent outbox for explicitly confirmed messages, with schedule, cancellation and bounded retry.
- Custom SMTP delivery with owner-confirmed DNS domain verification, authenticated TLS on ports 465 and 587, and private Bcc handling.
- Privacy preview with inactive links and warnings for detected credentials and personal identifiers. Confirmation applies to the saved draft, its format, the sender and attachments.
- Sent and Scheduled views for messages dispatched from Mail Center.
- Read-only incremental IMAP inbox imports, local conversation grouping for incoming references, and bounded plain-text readback over verified TLS.
- Encrypted draft attachments with MIME checks, authorized downloads and Gmail/Graph send serialization.
- Contact library with CSV round trips and suppression checks before delivery.
- Editable Arabic and English starters for all 13 template categories. Saved plain or formatted templates open in an owner-scoped draft.
- Persistent appearance controls and licensed Fluent UI color icons.
- Advanced local search for synchronized inbox summaries by sender, subject, preview and UTC dates. Search terms stay out of URLs.
- Local inbox, outbox and account counts with seven-day inbox statistics.
- DNS record checks and a TXT challenge for domain ownership.
- Owner-authorized setup after the existing cPanel file-only installation.

No production version has been assigned to these changes. Refer to the [acceptance matrix](ACCEPTANCE-MATRIX.md) for incomplete work and tests.
