# Personal portfolio continuation

Use the latest feature/me-nexvary-personal-portfolio HEAD and draft PR #86. Read docs/personal-site/HANDOFF.md, ACCEPTANCE-MATRIX.md, DEPLOYMENT.md, DESIGN-SPECIFICATION.md and CONTENT-INVENTORY.md first. RC4 follows RC3 at 510a895. The current ledger and branch history carry the evidence. Preserve corporate defaults, independent credentials, private portfolios and unpublished records. Never publish unapproved claims or change production, DNS, main or PR draft state without owner approval.

Use PHP 8.4, Composer 2 and Node 24. Run only relevant tests until final qualification. Set NEXVARY_SITE_MODE=personal for tests/personal and corporate for the upstream suite. RefreshDatabase destroys test tables, so use only disposable databases. Run Vite before browser QA and never rebuild while those tests run. Keep local passwords, test exports, backups and signing secrets out of git. Do not reformat unrelated resources.

Build from committed sources using scripts/build-personal.sh. Verify the exact archive and signed manifest, clean install and RC3 upgrade in isolated fixtures. Run the trusted offline updater only with traffic and jobs stopped. Never trust a public key just because it accompanies an archive. Document evidence and limits against the same 84 groups. Push only to the feature branch without merging or deploying.
