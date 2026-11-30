# Mail Center database

The current branch introduces `mail_drafts` `mail_accounts` and `mail_identities`. Each row belongs to a user, with foreign keys to the platform's existing account table. The draft index supports owner-scoped time ordering. Provider accounts are unique per owner, provider and remote identity. Sender identities link to provider-verified account addresses belonging to the owner, with optional linked Reply-To and encrypted signatures. Mail address, provider credentials, draft body, subject and recipients are encrypted with Laravel casts using the application key.

The migrations are under `app/MailCenter/Database/Migrations` and are registered in Laravel. The restricted v2 package carries those files as application paths. On an existing site, the code update can finish with its original file-only behavior. The owner opens Mail Center and authorizes **Activate Mail Center** to apply the scoped additive migrations. Neither update discovery nor package installation writes the schema. Fresh installations can apply the files through the existing Laravel installation procedure.

Code rollback preserves Mail Center's tables and data so that a later reinstallation can recover them. Database rollback or data removal is a separately authorized operation. Existing platform data and migration history are preserved during Mail Center activation.
