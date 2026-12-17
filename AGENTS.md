# Personal portfolio continuation

Use the latest feature/me-nexvary-personal-portfolio HEAD and draft PR #86. Read docs/personal-site/HANDOFF.md, ACCEPTANCE-MATRIX.md, DEPLOYMENT.md, DESIGN-SPECIFICATION.md and CONTENT-INVENTORY.md first. Read RELEASE-NOTES.md as well. The current ledger and branch history carry the evidence. Preserve corporate defaults, independent credentials, private portfolios and unpublished records. Never publish unapproved claims or change production, DNS, main or PR draft state without owner approval.

Use PHP 8.4, Composer 2 and Node 24. Run only relevant tests until final qualification. Set NEXVARY_SITE_MODE=personal for tests/personal and corporate for the upstream suite. RefreshDatabase destroys test tables, so use only disposable databases. Run Vite before browser QA and never rebuild while those tests run. Keep local passwords, test exports, backups and signing secrets out of git. Do not reformat unrelated resources.

## RC5 release hold

Runtime cb3cf22f3ad241645edef6e182955c35bd60daea. Candidate fedfc938a4081ced8a608db12f7576d8d014d44a under docs/personal-site/dist supersedes c4155e9. Local ledger 69/84. No RC5 publisher signature. No production use. See HANDOFF for remaining checks.

## Permanent publisher record · NEXVARY ME · 2026-12-17

Direct statement from the project owner on 17 December 2026, preserved verbatim:

> «لم أثبت الموقع على أي استضافة ولم أوزعه على مستخدمين ولا أحتفظ بأي نسخة من المفتاح».

The owner authorized a permanent Ed25519 successor for new pre-launch installations after a technical inventory of available sources. This supersedes the previous two-statement hold. Do not request the same confirmation again. The statement covers the owner's own hosting, distribution and custody. No independent custodian attestation is claimed.

The [inventory](docs/personal-site/HANDOFF.md#rc5-audit) found no recoverable private material for either [RC4 fingerprint](docs/personal-site/RELEASE-NOTES.md). Both source revisions used the same transient signer and cleared the key. Original hosts, external vaults, offline media and restricted secret metadata were unavailable. Preserve both historical releases. Stop and reconcile any later recovery or relying installation with the owner. No automatic trust migration or further replacement without explicit owner approval.

| Control | Verified state |
|---|---|
| Successor publisher | NEXVARY ME Ed25519 authorized for initial installations only. Key not generated. No public fingerprint yet. |
| Isolated provisioning system, custodian and owner-controlled recovery vault reference | Unassigned. No escrow or restore test. Record approved non-secret references here when available. |
| GitHub environment | `personal-release-signing` created on 2026-12-17 through the owner's local browser; environment ID 31170702768. Owner-authenticated API verified exact branch `feature/me-nexvary-personal-portfolio`, owner required reviewer, administrator bypass disabled and owner self-review enabled by explicit approved sole-custodian exception. No secret provisioned yet. |
| Workflow | [.github/workflows/personal-release-signing.yml](.github/workflows/personal-release-signing.yml) active, still pinned to the old candidate. |
| Requester and reviewer | Owner `nexvary` (ID 325503741) is authorized as sole requester, reviewer and custodian; no separate account required. Owner explicitly approved self-review exception; administrator bypass remains disabled. Exact reviewed SHA and branch checks remain mandatory. |
| RC5 | [Unsigned candidate and digests](docs/personal-site/RELEASE-NOTES.md) only. No signed package or transition approval for existing installations. |

## Signing and recovery

1. Create the authorized permanent identity once on the approved isolated signer. Derive SHA-256 over the raw 32-byte public key. Authenticate it with the owner through a channel independent of downloads. Record the fingerprint and recovery evidence before enabling signing. Reuse that identity for future releases. On recovery failure suspend signing.
2. Under dual control restore only in an isolated signing system from the owner's encrypted vault. Verify the derived pin and a fresh challenge signature. Maintain an encrypted offline recovery copy wrapped with a separate owner-controlled KMS key, restrict and audit access, test restoration before activation and after custody changes. Record the vault reference, date and result only. Never put secret material in Git, logs, files in this workspace, chat or packages.
3. The owner authorized workflow-only PR #87. Commit 93997c7 registered .github/workflows/personal-release-signing.yml on main, verified active. Any required workflow revision must use a separate workflow-only PR. Do not merge PR #86. The historical integration returned HTTP 403, but the owner-authorized local browser and authenticated CLI created and verified the protected Environment on 2026-12-17. Retain sole owner review, permitted owner self-review by explicit exception, no admin bypass and only the exact feature branch above. Protect workflow edits and review all jobs at dispatch SHA before approval. Confirm policy API visibility and test refusal first. Only the custodian may provision the authorized publisher’s base64 32-byte seed as environment-only PERSONAL_ED25519_SEED. No repository secret, local signing or test key fallback.
4. For this transition update scripts/personal-manifest.py, scripts/sign-personal.php and the packaged installation instructions together. Rebuild a distinct candidate and refresh source, candidate, signer and manifest checks in the workflow-only PR. Restrict dispatch and reruns to the authorized requester. A separate builder runs scripts/build-personal.sh from the reviewed commit. Compare unpacked hashes with the reviewed inventory. After verified recovery, environment setup and qualification against the approved pin, the expressly authorized owner requester `nexvary` may dispatch on the feature branch with full source SHA and manifest digest in RELEASE-NOTES. Require passing qualification and inventory match. Owner independently checks the SHA, workflow and evidence before signing. The signing job emits only a detached signature. An independent publisher must verify it with the preinstalled pin per DEPLOYMENT, repeat signed offline upgrade and rollback and re-download and compare every file. No automatic publication.
5. The workflow requires byte-identical definitions on main and the feature branch. Obtain owner approval before merging workflow revisions. For a new version update the runtime, build, manifest, workflow, verifier compatibility, test fixtures and migration path together. Keep publisher identity, never replace an already signed version. Use disposable clean installs, test failure recovery and both modes, and keep the same 84 groups. Push only to the feature branch.
