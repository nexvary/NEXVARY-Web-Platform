# Mail Center update channel

Use the existing **Release Gate** and **Publish Verified Update** workflows, the existing `update-channel` branch and `update-manifest.json`. The download uses `nexvary-cpanel-v2` and GitHub Releases. The current verification scheme uses SHA-256 for the archive and each declared payload entry. The installed release verifies the archive before applying files.

Mail Center migrations travel within the allowed application tree. The manifest's `migrations: false` declares that the package applies no migrations during the website update. Once the owner installs the code, the existing owner console offers a separate, explicit Mail Center activation step. See [database behavior](DATABASE.md).

## Release Gate on a development branch

A pull-request run executes the full gate when the existing `release-candidate` label is applied to a commit that is ready for release review. The workflow can also run on a development branch through **Actions → Release Gate → Run workflow** using an account with permission to dispatch Actions, or through the same workflow's GitHub CLI dispatch. That manual run can validate the draft without publishing. GitHub returned HTTP 403 for the currently connected CLI integration's dispatch attempt. GitHub permissions govern both paths.

The publication workflow accepts only a successful Release Gate triggered by a push to `main`. Follow normal review and branch protection for the merge after release acceptance. A development branch, a draft PR run and a manually dispatched workflow cannot publish through that workflow. The owner performs installation through the existing update page.
