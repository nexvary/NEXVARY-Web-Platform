#!/usr/bin/env bash
# Reconstruct only the reviewed unsigned candidate. No signing credentials.
set -euo pipefail
dist=docs/personal-site/dist
old=NEXVARY-ME-1.0.0-rc.6.1
new=NEXVARY-ME-1.0.0-rc.6.2
out=${1:-artifacts/rc62}
mkdir -p "$out"
test ! -e "$out/$new.zip"
tmp=$(mktemp -d "$out/.recovery.XXXXXXXX")
python3 scripts/verify-personal-signature.py "$dist" 1.0.0-rc.6.1 58a53f99250fbbc6b98d4aa9e249d169817e9c4da134478a2cb117d958858619
echo "1ee0a534c69fce53be82b467d6a8504e2feebbec8f8ebd393d21995d6c8a4841  $dist/RC62-recovery.patch.gz" | sha256sum -c -
echo "c26e8bd47e37de7185601b52a0af9393f2c912466a30e0c1921b93c88a6bde73  $dist/$new.json" | sha256sum -c -
cp "$dist/$old.zip" "$tmp/candidate.zip"
gzip -dc "$dist/RC62-recovery.patch.gz" | (cd "$tmp" && GIT_CEILING_DIRECTORIES="$(dirname "$PWD")" git apply --no-index --binary --include=candidate.zip -)
echo "f2611c1c365d738c87a79a7cb78a1cb4a327c3fa9653dda240f7f3e52cc1f6e4  $tmp/candidate.zip" | sha256sum -c -
mv "$tmp/candidate.zip" "$tmp/$new.zip"
cp "$dist/$new".{files.json,json,pub,zip.sha256} "$tmp/"
python3 scripts/personal-manifest.py "$tmp" cbb3774f744148ed543ea8ffda786f882373ac6d --verify
mv "$tmp/$new".* "$out/"
rmdir "$tmp"
echo "UNSIGNED: $out/$new.zip"
