# Changes

## Backup Manager qualification · unreleased

- Added independent encrypted full archives, private stage validation, authenticated operation recovery and owner dashboard.
- Added SQL import comparisons, dependency audits and engine parity checks, fault injection and resource measurements. See BACKUP-ACCEPTANCE.json.
- Hold deployment. Existing distribution channels and signing trust remain unchanged.


## Backup Manager 0.1 · unreleased

- Added a private authenticated v1 recovery index, encrypted streaming ZIP and verification-first retention.
- Added isolated corporate and personal integration tracks. See DEVELOPMENT_HANDOFF.md for the scope of each.
- Kept the production release version and trust configuration unchanged.

## Phase III · unreleased

- Preserved rollback identities across failed updates and limited cleanup to identified transient data.
- Added optional isolated SQL trials, authenticated queue cancellation and resume, HTTP workflow tests and registry I/O fault tests.
- Fixed SQLite migration rollback order for indexed role and review columns. Publication remains blocked.

## Backup Manager · Phase IV · Unreleased

Defer expensive owner actions to the scheduler, handle Inertia password returns, isolate health cache and alert suppression, retry failed delivery, configure UTC scheduling and early warnings. Added crash, disk, inode, quota, SQL disconnect and mutex recovery tests. Personal owner discovery and verified staging use the original publisher pin. The rc.6.42 build is unsigned.
