# NEXVARY Web Platform

Follow the repository's established Laravel, Inertia, CI and release conventions.

## Mail Center

- Use the [V1 Core acceptance matrix](docs/mail-center/V1-ACCEPTANCE-MATRIX.md) to select and close work for the first owner-operated release. The [engineering mission](docs/mail-center/ENGINEERING-MISSION.md) and [full acceptance matrix](docs/mail-center/ACCEPTANCE-MATRIX.md) retain the complete requirements and evidence. Update affected original criteria when new evidence warrants it.
- At the start of each session, fetch the current head of the Mail Center draft PR, read the V1 matrix and compare its rows with current code, tests and CI. Pick the first unblocked milestone in the matrix and finish a complete workflow through the owner console. Reuse the existing provider adapters, authorization and delivery controls.
- Run focused tests during development and broader regression checks at milestone closure. Record the test commands, outcomes and evidence against the affected criteria. Distinguish simulated providers, an isolated TLS fixture and live provider staging. Record the dependency and continue with independent work when live acceptance is blocked.
- Commit and push verified milestones to `codex/nexvary-mail-center` while PR [#80](https://github.com/nexvary/NEXVARY-Web-Platform/pull/80) remains a draft. Verify the remote SHA and record CI results for that SHA. Build distribution packages at release-candidate validation or when testing a change to the updater requires one.
- Keep release publication on the [existing GitHub Actions and update channel](docs/mail-center/UPDATE-CHANNEL.md). Owner approval is required before changing the PR's review state, merging or triggering publication. The owner initiates production installation and Mail Center activation.
