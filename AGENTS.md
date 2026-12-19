## Backup Manager development hold

Read DEVELOPMENT_HANDOFF.md and BACKUP-ACCEPTANCE.json before work on the vault. Test only in disposable roots. Never sign, deploy, change trust, prune unknown files, or operate on live data during development. Keep corporate and personal changes on separate bases. Synchronize shared PHP vault, policy, monitor and their tests between integration branches. Preserve prior releases, legacy rollback trees and both manually protected historical archives. A failed gate keeps both PRs in draft.
