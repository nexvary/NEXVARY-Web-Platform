## Backup Manager development hold

Read DEVELOPMENT_HANDOFF.md and BACKUP-ACCEPTANCE.json before work on the vault. Test only in disposable roots. Never sign, deploy, change trust, prune unknown files, or operate on live data during development. Keep corporate and personal changes on separate bases. Synchronize shared PHP vault, policy, monitor and their tests between integration branches. Preserve prior releases, legacy rollback trees and both manually protected historical archives. A failed gate keeps both PRs in draft.

## Backup Manager qualification

Keep both draft integration branches isolated. Run BackupParityTest with BACKUP_PEER_ROOT set to the other working tree. Review both implementations before updating tests/backup-shared.json together. Explain any divergence in DEVELOPMENT_HANDOFF.md. Never use a production DB, mail transport, signing key or backup in drills. A green local run does not lift the release hold.
