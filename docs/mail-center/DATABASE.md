# Mail Center database

The current branch introduces `mail_drafts` `mail_accounts` `mail_identities` `mail_messages` `mail_deliveries` `mail_attachments` and `mail_library_items`. Each row belongs to a user, with foreign keys to the platform's existing account table. The draft index supports owner-scoped time ordering. Provider accounts are unique per owner, provider and remote identity. Sender identities link to provider-verified account addresses belonging to the owner, with optional linked Reply-To and encrypted signatures. Inbox summaries are unique by account and provider-message hash. The sender, subject and preview are encrypted. Each custom account stores an encrypted IMAP UIDVALIDITY and high-water UID. The cursor advances in the same database transaction as its batch. The outbox snapshots the confirmed message in an encrypted column and uses one unique row per draft. Mail address, provider credentials, draft body, subject and recipients are encrypted with Laravel casts using the application key.

The migrations are under `app/MailCenter/Database/Migrations` and are registered in Laravel. The restricted v2 package carries those files as application paths. On an existing site, the code update can finish with its original file-only behavior. The owner opens Mail Center and authorizes **Activate Mail Center** to apply the scoped additive migrations. Neither update discovery nor package installation writes the schema. Fresh installations can apply the files through the existing Laravel installation procedure.

Code rollback preserves Mail Center's tables and data so that a later reinstallation can recover them. Database rollback or data removal is a separately authorized operation. Existing platform data and migration history are preserved during Mail Center activation.

Drafts carry a text, Markdown or rich HTML format flag. The additive format migration defaults existing drafts to text. The body stays in the existing encrypted column. Mail Center keeps the confirmed text and, when selected, the sanitized HTML in the existing encrypted delivery snapshot.

Replies created from a readable message can store a nullable, encrypted reference on the draft. Existing drafts have an empty reference and keep their prior delivery behavior. A confirmed reply carries its reference in the encrypted outbox snapshot.

Cached Inbox messages store a star flag. Confirmed mailbox actions advance a per-mailbox revision so a stale synchronization snapshot cannot overwrite the confirmed state. Both changes are additive and their defaults preserve existing mail records.
