# Mail Center rollback

Use **Updates → Restore previous release** in the existing owner console to restore the previous code and dependencies. This action requires owner authorization and a saved update backup. The Mail Center activation changes only its additive tables. They remain in place when the previous code is restored.

Record the release version and health checks before rollback. Verify the owner login and representative public pages after rollback. A later Mail Center installation can use the existing tables and data. A site data restore, table removal or encryption-key restore requires its own recovery procedure and decision.

The development branch is not a replacement for the approved update-release workflow.

## Data recovery rehearsal

Before an approved production operation, use the hosting backup system to capture an encrypted database and application-storage snapshot for the installed version. Record the recovery time and verify access to the backup off the host. Store the application's encryption key in the approved secret store with separate access controls. Losing that key can make encrypted Mail Center records unreadable.

Restore the matching application revision, database and storage to an isolated environment. Supply the matching key through its protected environment configuration. Keep outbound jobs stopped and provider writes blocked. Verify owner authentication, selected encrypted draft and attachment reads, mailbox ownership, and queued or deferred counts. Confirm that the recovered clock and database migrations match the release before asking the owner to approve production recovery.

Before restarting delivery after a real recovery, review all restored Sending, Queued and Deferred jobs against the provider's Sent records. A backup can predate provider acceptance of a message. Replaying its queue without reconciliation can duplicate delivery.

The owner data export is a portable copy of selected records. Recovery requires the encrypted database and storage snapshots together with their key.
