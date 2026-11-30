# Mail Center rollback

Use **Updates → Restore previous release** in the existing owner console to restore the previous code and dependencies. This action requires owner authorization and a saved update backup. The Mail Center activation changes only its additive tables. They remain in place when the previous code is restored.

Record the release version and health checks before rollback. Verify the owner login and representative public pages after rollback. A later Mail Center installation can use the existing tables and data. A site data restore, table removal or encryption-key restore requires its own recovery procedure and decision.

The development branch is not a replacement for the approved update-release workflow.
