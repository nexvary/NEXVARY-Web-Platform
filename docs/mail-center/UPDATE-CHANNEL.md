# Mail Center update channel

Use the existing **Release Gate** and **Publish Verified Update** workflows, the existing `update-channel` branch and `update-manifest.json`. The download uses `nexvary-cpanel-v2` and GitHub Releases. The current verification scheme uses SHA-256 for the archive and each declared payload entry. The installed release verifies the archive before applying files.

Mail Center migrations travel within the allowed application tree. The manifest's `migrations: false` declares that the package applies no migrations during the website update. Once the owner installs the code, the existing owner console offers a separate, explicit Mail Center activation step. See [database behavior](DATABASE.md).

## Release Gate on a development branch

A pull-request run executes the full gate when the existing `release-candidate` label is applied to a commit that is ready for release review. The workflow can also run on a development branch through **Actions → Release Gate → Run workflow** using an account with permission to dispatch Actions, or through the same workflow's GitHub CLI dispatch. That manual run can validate the draft without publishing. An earlier integration returned HTTP 403 for manual dispatch. The authorized dispatch for this candidate is recorded below. GitHub permissions govern both paths.

The publication workflow accepts only a successful Release Gate triggered by a push to `main`. Follow normal review and branch protection for the merge after release acceptance. A development branch, a draft PR run and a manually dispatched workflow cannot publish through that workflow. The owner performs installation through the existing update page.

## V1 Core internal candidate qualification

The internal manifest uses version `1.0.815` and code commit `29fa672946b820b756316c9dc90a14d9796aa210`. The official release baseline and public channel remain `v1.0.814`. The candidate archives are retained privately. [Code commit](https://github.com/nexvary/NEXVARY-Web-Platform/commit/29fa672946b820b756316c9dc90a14d9796aa210)

| Check | Command and result |
| --- | --- |
| Production dependencies and build | `composer install --no-dev --prefer-dist --optimize-autoloader`, `composer check-platform-reqs --no-dev`, `npm ci` and `npm run build` passed in a clean archive of the tested commit. |
| cPanel layout and manifest | `bash scripts/build-cpanel.sh` and `python3 scripts/verify-cpanel-artifact.py NEXVARY-cPanel-Ready.zip` verified 8,543 packaged files. `python3 scripts/build-update.py NEXVARY-cPanel-Ready.zip NEXVARY-update.zip --version 1.0.815 --commit 29fa672946b820b756316c9dc90a14d9796aa210` produced `nexvary-cpanel-v2` with `migrations: false`. ZIP CRC and SHA-256 checks matched all 8,515 payload entries against the cPanel bundle. |
| Upgrade from v1.0.814 | `php scripts/test-update-artifact.php NEXVARY-update.zip v1.0.814/NEXVARY-cPanel-Ready.zip 1.0.814` passed the split-root update, separate Mail Center activation, rollback and fresh-process bilingual public smoke checks. |
| Upgrade from v1.0.808 | `php scripts/test-update-artifact.php NEXVARY-update.zip v1.0.808/NEXVARY-cPanel-Ready.zip 1.0.808` passed the same checks on a separate copy. |
| Release Gate | The pull-request trigger skipped its jobs because PR #80 has no `release-candidate` label. An authorized `gh workflow run ci.yml --ref codex/nexvary-mail-center` ran and passed the full development-branch gate on the exact candidate commit, including dependency integrity, backend, frontend, static security and Chromium. The hosted visual job passed 98 checks and skipped two opt-in provider-simulation cases. The local Chromium run enabled that fixture and passed all 100 checks. [Pull-request gate](https://github.com/nexvary/NEXVARY-Web-Platform/actions/runs/46470091998) · [Manual gate](https://github.com/nexvary/NEXVARY-Web-Platform/actions/runs/46470186392) |

The update harness compared the installed database before activation, preserved protected inputs, tested the public routes, robots rules and sitemap, then verified that rollback restored the prior release marker while retaining explicitly activated tables.

| Archive | Size in bytes | SHA-256 |
| --- | ---: | --- |
| `NEXVARY-update.zip` | 26,765,147 | `c34d9e6dbeb61e91655860b62617886f41f64127305af5f6c2759ea20a7fe452` |
| `NEXVARY-cPanel-Ready.zip` | 27,108,677 | `93f81fdaaa7d62f4f8233bd8db1b281d15cca2c292252cd89d10e649bdfcfee3` |

### Candidate readback and retention

The original `1.0.815` archives were present and readable. The two archive SHA-256 values and ZIP checks matched the table above. A second readback verified the update manifest identity and all 8,515 entry digests. A content-addressed copy under the private task workspace's `mail-candidate/retained/1.0.815/<update-sha256>/` includes both archives, `SHA256SUMS`, `NEXVARY-UPDATE.json`, `dependencies.json` and `provenance.json`. The bundle contains 99 installed production Composer packages. The inventory also records 369 entries from the build's npm lockfile. Inventory SHA-256 is `7c8d632d59c4f074fc3491c648345f9a9b7c3bd404f6d9302dcf10d7bbbaa849`.

Retention copies use private workspace directories and files with modes `0700` and `0600` respectively. The verified copies are available within the task workspace lifetime. A durable internal storage location and its retention policy still require designation. The official tag and public update channel remain on `v1.0.814`.

## Rebuilt internal candidate

The original archive bytes were unavailable in the recovery workspace. A clean worktree at `29fa672946b820b756316c9dc90a14d9796aa210` produced a new, unpublished internal build of `1.0.815` using the official packaging scripts. Identify this build by its new digests.

| Archive | Size in bytes | SHA-256 |
| --- | ---: | --- |
| `NEXVARY-update.zip` | 26,765,961 | `00b9063aa8a2dd695170c8d7611202a99ea6d173e45a0eedb2920ee788a77a25` |
| `NEXVARY-cPanel-Ready.zip` | 27,108,687 | `57e1d9f38ebbeee1b58d49f9c14509ff47036125a3378c8985f338fd27e131f8` |

The production dependency platform check passed on PHP 8.4.27. The cPanel verifier checked 8,543 packaged files. Both ZIPs passed CRC checks, and all 8,515 update entry digests and bytes matched the cPanel bundle. The actual rebuilt update passed installation, separate Mail Center activation, bilingual public smoke tests and rollback against the official `v1.0.814` and `v1.0.808` cPanel baselines. The private provenance package records the exact manifest, hashes, toolchain, 99 installed production Composer packages and 369 npm lockfile entries. The existing [Release Gate](https://github.com/nexvary/NEXVARY-Web-Platform/actions/runs/46470186392) qualifies the same application commit.
