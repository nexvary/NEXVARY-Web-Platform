# Mail Center update channel

Use the existing **Release Gate** and **Publish Verified Update** workflows, the existing `update-channel` branch and `update-manifest.json`. The download uses `nexvary-cpanel-v2` and GitHub Releases. The current verification scheme uses SHA-256 for the archive and each declared payload entry. The installed release verifies the archive before applying files.

Mail Center migrations travel within the allowed application tree. The manifest's `migrations: false` declares that the package applies no migrations during the website update. Once the owner installs the code, the existing owner console offers a separate, explicit Mail Center activation step. See [database behavior](DATABASE.md).
