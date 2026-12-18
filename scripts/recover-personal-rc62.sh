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
echo "f7a0b19386bc285c448c6f23997996686393b1e15c6fae346fa8d887bd2d29ab  $dist/RC62-recovery.patch.gz" | sha256sum -c -
echo "5dafed60d0a6931824a95ba8e07b2768e2e322d5ed3f7d59ae072af547200e93  $dist/$new.json" | sha256sum -c -
cp "$dist/$old.zip" "$tmp/candidate.zip"
gzip -dc "$dist/RC62-recovery.patch.gz" | (cd "$tmp" && GIT_CEILING_DIRECTORIES="$(dirname "$PWD")" git apply --no-index --binary --include=candidate.zip -)
echo "38cc25e177f2733aefb20048984c83d2f0568475c8bb4692340462afd084db38  $tmp/candidate.zip" | sha256sum -c -
mv "$tmp/candidate.zip" "$tmp/$new.zip"
cp "$dist/$new".{files.json,json,pub,zip.sha256} "$tmp/"
python3 scripts/personal-manifest.py "$tmp" dd494d862fce0e613747cb296ac1a50cbae85adf --verify
mv "$tmp/$new".* "$out/"
rmdir "$tmp"
echo "UNSIGNED: $out/$new.zip"
