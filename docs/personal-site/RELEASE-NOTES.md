# NEXVARY ME 1.0.0-rc.5 · UNSIGNED

[Qualification ZIP](dist/NEXVARY-ME-1.0.0-rc.5.zip) · [SHA-256](dist/NEXVARY-ME-1.0.0-rc.5.zip.sha256) · [Manifest](dist/NEXVARY-ME-1.0.0-rc.5.json) · [Inventory](dist/NEXVARY-ME-1.0.0-rc.5.files.json) · [RC4 public key](dist/NEXVARY-ME-1.0.0-rc.5.pub) · [Runbook](DEPLOYMENT.md)

Qualification only. Unsigned. The owner authorized a permanent Ed25519 successor for new pre-launch installations after the available-source inventory. Provisioning is pending. Preserve existing pins. Runtime cb3cf22f3ad241645edef6e182955c35bd60daea and artifacts fedfc938a4081ced8a608db12f7576d8d014d44a supersede the unsigned c4155e9 candidate after mobile reflow correction. New checks cover localized errors, pinned publisher identity, inventory, maintenance and rollback.

```
ZIP SHA-256       f18cdbbaac3c3daef7cf5980bc9b4c2f9f56b75be16c2342632ad93cee151245
Manifest SHA-256  201de09daee4cf7ed089cec272d592041add0470c26b9c6adc89291ac9bc6a66
Inventory SHA-256 87f717f8bc7365b29db4f833c243709ab10d5c4c648121bcfa6f5f57c19807c6
Raw key SHA-256   1f49cb681b3c7a0aebe41e3d0cd3b6edbe8c47d70a7a890c2c313d4f72f3395a
```

## RC4 trust inventory

Both historical signatures and signed ZIP hashes verified. SHA-256 fingerprints below cover the decoded 32-byte public keys.

| Artifact commit | Fingerprint | Status |
|---|---|---|
| 845a608 | `7fe20f74b98002e48df4927834670b852154dd71eac1d326c3891be1c4467143` | Historical only |
| f42b37d | `1f49cb681b3c7a0aebe41e3d0cd3b6edbe8c47d70a7a890c2c313d4f72f3395a` | Last approved RC4 baseline |

No successor key or signature exists. The RC5 manifest binds the final RC4 fingerprint. A successor must use a newly reviewed manifest and matching signer checks. Preserve all historical artifacts.

The [owner record](../../AGENTS.md) and [technical inventory](HANDOFF.md#rc5-audit) supersede the previous hold. Both historical signatures verified independently. Each failed against a modified manifest and against the RC5 manifest. These checks do not qualify a successor. A new build is required because INSTALL.md carries baseline-specific trust instructions. Keep fedfc93 unchanged.

### RC5 evidence check · 2026-12-17 UTC

All five RC5 artifact blob IDs at 2b65b76 match fedfc93. The manifest digest and SHA-256 of the hex-decoded public key were independently recomputed. The key matches f42b37d. The signing workflow blob on both main and the feature branch was `f590d5b541a05a22a4511ca12e0d9be8580316e9`. There is no signed RC5 download. See [custody and distribution evidence](HANDOFF.md#rc5-audit).

## Signed baseline · NEXVARY ME 1.0.0-rc.4

[ZIP](dist/NEXVARY-ME-1.0.0-rc.4.zip) · [SHA-256](dist/NEXVARY-ME-1.0.0-rc.4.zip.sha256) · [Manifest](dist/NEXVARY-ME-1.0.0-rc.4.json) · [Signature](dist/NEXVARY-ME-1.0.0-rc.4.sig) · [Public key](dist/NEXVARY-ME-1.0.0-rc.4.pub) · [Maintenance guide](DEPLOYMENT.md)

Use runtime 577141f47f4497ea4edf4b6d39d61213421a6769 and the final signed artifacts at f42b37de877b24f94068af75f2bbc3fc11057718. Earlier RC4 builds have different signatures. Independently authenticate the reviewed commit and pin the public key before trusting an update.

```
SHA-256  54e2099af1431d332f44d37188cd0ce4181b8dc331fa4ce8df654b1a5ac286fd
Ed25519  26691b932197e7a1c694ed536a9e95512fc9d647ba4bc86c58b7cadc24f5d33a
```

The release supports a new installation or a signed upgrade from RC3 only. Owner requests cannot run shell commands. The trusted CLI requires offline maintenance. Current evidence and limitations are in [HANDOFF](HANDOFF.md).
