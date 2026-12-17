# RC6.1 · protected qualification

Owner authorization for workflow-only #89 was received and used after successful audit. Merge b89d7e4877c3da47a990178f9f9eefc4e8b551a5 and feature synchronization 3ca4895989cdcbbed4612f541c69fa4d3ce02f38 both contain signing workflow blob e663c5b4a21703e93d894c008118d96e235e5b32. Preserve this exact dispatch and approved candidate. PR #86 stays draft. Do not merge the site, deploy, change DNS, replace keys, request secrets or rebuild the ZIP.

Resume [run 50169203552](https://github.com/nexvary/NEXVARY-Web-Platform/actions/runs/50169203552) by checking the sign job and artifacts first. Qualification passed. Owner review at the protected environment is separate from #89. No approval by proxy. Verify the artifact digest and detached signature against the independently recorded permanent pin before any signed tests. See HANDOFF, RELEASE-NOTES and DEPLOYMENT. Historical review instructions below are superseded.

---

# NEXVARY ME 1.0.0-rc.6.1 · owner review pending

Continue from the RC6.1 sections of HANDOFF, RELEASE-NOTES, ACCEPTANCE-MATRIX, DEPLOYMENT and DESIGN-SPECIFICATION in docs/personal-site. The owner authorized preparation and submission of [workflow-only PR #89](https://github.com/nexvary/NEXVARY-Web-Platform/pull/89) for review before merge. The feature PR #86 stays draft. No live publication, DNS changes, replacement keys or new custody statements.

After explicit owner approval and workflow merge, sync just the reviewed workflow to feature/me-nexvary-personal-portfolio. Verify the exact signing file on both branches, the approved release pins, candidate ancestry, requester identity and protected environment again before dispatch. No administrator bypass. Require owner review at the environment gate. Use the permanent pin below. Verify the detached artifact independently with scripts/verify-personal-signature.py and the reviewed manifest digest. Run the signed install and offline upgrade suite on disposable databases as described in DEPLOYMENT. Never use a fixture signature for qualification. Keep the reviewed ZIP unchanged.

---

# NEXVARY ME · 1.0.0-rc.6 · unsigned qualification hold

Start with the RC6 entries in HANDOFF, ACCEPTANCE-MATRIX, DESIGN-SPECIFICATION, RELEASE-NOTES and DEPLOYMENT under docs/personal-site. Keep PR #86 a draft. No main changes, live deployment, DNS, key changes or distribution approval. The owner supplied the RC6 Arabic and English references and standalone reactor. Do not request them or the prior custody statement again. Use personal:showcase only on a reviewed installation. It makes curated entries visible. All GitHub imports remain drafts until manual publication.

RC5 signing evidence below is historical. Both registered workflow definitions still reference RC5. Before any RC6 dispatch obtain owner approval for a workflow-only PR, update the release paths, runtime, candidate, signer hash and manifest digest from RELEASE-NOTES, then verify identical signing definitions on main and feature. Check environment protection and require owner dispatch and review. Never copy the RC5 signature, swap trust anchors or sign a candidate with a fixture key. Repeat signed qualification after independent verification.

---

# Personal portfolio continuation

Use the latest feature/me-nexvary-personal-portfolio HEAD and draft PR #86. Read docs/personal-site/HANDOFF.md, ACCEPTANCE-MATRIX.md, DEPLOYMENT.md, DESIGN-SPECIFICATION.md and CONTENT-INVENTORY.md first. Read RELEASE-NOTES.md as well. The current ledger and branch history carry the evidence. Preserve corporate defaults, independent credentials, private portfolios and unpublished records. Never publish unapproved claims or change production, DNS, main or PR draft state without owner approval.

Use PHP 8.4, Composer 2 and Node 24. Run only relevant tests until final qualification. Set NEXVARY_SITE_MODE=personal for tests/personal and corporate for the upstream suite. RefreshDatabase destroys test tables, so use only disposable databases. Run Vite before browser QA and never rebuild while those tests run. Keep local passwords, test exports, backups and signing secrets out of git. Do not reformat unrelated resources.

## RC5 signed qualification candidate — production hold

Runtime 9fd0e69b994344316b8e490cbb2fd69f68fd55b4. Successor candidate 964ace40886dcded955c43148037d78b883ac223. Signed by the permanent publisher in [run 50098888876](https://github.com/nexvary/NEXVARY-Web-Platform/actions/runs/50098888876); same owner-operated local system separately verified the detached signature using OpenSSL, rejected modified manifest and final RC4 pin. Old unsigned candidate fedfc938 remains immutable in history. Local ledger 69/84; exact signed clean install, isolated upgrade/rollback and external qualifications remain pending. No live use or automatic trust migration. Do not regenerate or ask for keys already provisioned. See HANDOFF.

## Permanent publisher record · NEXVARY ME · 2026-12-17

Direct statement from the project owner on 17 December 2026, preserved verbatim:

> «لم أثبت الموقع على أي استضافة ولم أوزعه على مستخدمين ولا أحتفظ بأي نسخة من المفتاح».

The owner authorized a permanent Ed25519 successor for new pre-launch installations after a technical inventory of available sources. This supersedes the previous two-statement hold. Do not request the same confirmation again. The statement covers the owner's own hosting, distribution and custody. No independent custodian attestation is claimed.

The [inventory](docs/personal-site/HANDOFF.md#rc5-audit) found no recoverable private material for either [RC4 fingerprint](docs/personal-site/RELEASE-NOTES.md). Both source revisions used the same transient signer and cleared the key. Original hosts, external vaults, offline media and restricted secret metadata were unavailable. Preserve both historical releases. Stop and reconcile any later recovery or relying installation with the owner. No automatic trust migration or further replacement without explicit owner approval.

| Control | Verified state |
|---|---|
| Successor publisher | NEXVARY ME permanent Ed25519 identity provisioned once on the owner-controlled isolated signer on 2026-12-17. Raw public-key SHA-256: `3e58f7436953d53594b7294ecc8b6cb249532eaf96eaab425b7cad3a78bc16d6`; public key hex: `1208d43b7c188ba556d3d6555b2cf70f8f9df23705a3b4c7f0fc2fd9f61447f7`. Initial installations only; no live RC4 trust migration. |
| Isolated provisioning system, custodian and owner-controlled recovery vault reference | Custodian and sole reviewer/requester: owner `nexvary`. Isolated local provisioning and DPAPI operational vault `ME-ED25519-20261217-01`; separate passphrase-encrypted PKCS#8 recovery copy tested by fresh challenge and fingerprint verification. Owner acknowledged separate passphrase custody. Physically offline/off-site copy not independently verified; owner should retain the encrypted recovery copy separately. No private material in Git. |
| GitHub environment | `personal-release-signing` created on 2026-12-17 through the owner's local browser; environment ID 31170702768. Owner-authenticated API verified exact branch `feature/me-nexvary-personal-portfolio`, owner required reviewer, administrator bypass disabled and owner self-review enabled by explicit approved sole-custodian exception. Environment-only `PERSONAL_ED25519_SEED` was bound from DPAPI after checking owner, branch, environment guards and derived fingerprint. Never request or expose its value. |
| Workflow | [.github/workflows/personal-release-signing.yml](.github/workflows/personal-release-signing.yml) active; workflow-only PR #88 merged at `54930bfc46e7af85237dda72cdc18b075380b86f`; matched workflow blob `9994eb6e388900fa8873eedbabf0806c5b934b8f` at dispatch. Run 50098888876 succeeded. |
| Requester and reviewer | Owner `nexvary` (ID 325503741) is authorized as sole requester, reviewer and custodian; no separate account required. Owner explicitly approved self-review exception; administrator bypass remains disabled. Exact reviewed SHA and branch checks remain mandatory. |
| RC5 | [Signed candidate and digests](docs/personal-site/RELEASE-NOTES.md); draft qualification only, no live release or trust migration. |

## Signing and recovery

1. Create the authorized permanent identity once on the approved isolated signer. Derive SHA-256 over the raw 32-byte public key. Authenticate it with the owner through a channel independent of downloads. Record the fingerprint and recovery evidence before enabling signing. Reuse that identity for future releases. On recovery failure suspend signing.
2. Under the documented sole-owner exception (restore under dual control when a separate custodian becomes available), restore only in the designated isolated signing system from the owner's encrypted vault. Verify the derived pin and a fresh challenge signature. Maintain the tested passphrase-encrypted PKCS#8 recovery copy in separately controlled offline storage, restrict and audit access, test restoration before activation and after custody changes. Record the vault reference, date and result only. Never put secret material in Git, logs, files in this workspace, chat or packages.
3. The owner authorized workflow-only PR #87. Commit 93997c7 registered .github/workflows/personal-release-signing.yml on main, verified active. Any required workflow revision must use a separate workflow-only PR. Do not merge PR #86. The historical integration returned HTTP 403, but the owner-authorized local browser and authenticated CLI created and verified the protected Environment on 2026-12-17. Retain sole owner review, permitted owner self-review by explicit exception, no admin bypass and only the exact feature branch above. Protect workflow edits and review all jobs at dispatch SHA before approval. Confirm policy API visibility and test refusal first. Only the custodian may provision the authorized publisher’s base64 32-byte seed as environment-only PERSONAL_ED25519_SEED. No repository secret, local signing or test key fallback.
4. For this transition update scripts/personal-manifest.py, scripts/sign-personal.php and the packaged installation instructions together. Rebuild a distinct candidate and refresh source, candidate, signer and manifest checks in the workflow-only PR. Restrict dispatch and reruns to the authorized requester. A separate builder runs scripts/build-personal.sh from the reviewed commit. Compare unpacked hashes with the reviewed inventory. After verified recovery, environment setup and qualification against the approved pin, the expressly authorized owner requester `nexvary` may dispatch on the feature branch with full source SHA and manifest digest in RELEASE-NOTES. Require passing qualification and inventory match. Owner independently checks the SHA, workflow and evidence before signing. The signing job emits only a detached signature. Verify it separately with the preinstalled pin per DEPLOYMENT using an independent implementation; repeat signed offline upgrade and rollback and re-download and compare every file before release publication. No automatic publication.
5. The workflow requires byte-identical definitions on main and the feature branch. Obtain owner approval before merging workflow revisions. For a new version update the runtime, build, manifest, workflow, verifier compatibility, test fixtures and migration path together. Keep publisher identity, never replace an already signed version. Use disposable clean installs, test failure recovery and both modes, and keep the same 84 groups. Push application and evidence only to the feature branch; workflow-only PRs to main require owner authorization.

### Permanent procedure for future accounts

Do not create another key. Do not request the owner's original statement or signing credentials again. For each new version independently review the exact sources, candidate manifest, complete file inventory, signature program, branch and environment protection; obtain owner approval for a workflow-only PR if pins change. Dispatch as `nexvary` only; let qualification complete before the manual environment approval. Run the separate verification and tamper tests, record immutable digests and artifact references, then update the acceptance ledger. If the environment secret is unavailable, the owner/custodian restores from vault `ME-ED25519-20261217-01` locally, verifies fingerprint and binds it directly to that environment using authenticated CLI stdin; do not print material. This is an owner-operated exception, not independent dual custody.
