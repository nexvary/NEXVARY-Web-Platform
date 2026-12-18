#!/usr/bin/env bash
# Reconstruct only the reviewed unsigned candidate. No signing credentials.
set -euo pipefail
dist=docs/personal-site/dist
old=NEXVARY-ME-1.0.0-rc.6.2
new=NEXVARY-ME-1.0.0-rc.6.3
out=${1:-artifacts/rc63}
mkdir -p "$out"
test ! -e "$out/$new.zip"
tmp=$(mktemp -d "$out/.recovery.XXXXXXXX")
python3 scripts/verify-personal-signature.py "$dist" 1.0.0-rc.6.2 c26e8bd47e37de7185601b52a0af9393f2c912466a30e0c1921b93c88a6bde73
cat "$dist/RC63-recovery.patch.gz" "$dist"/RC63-part*.gz | sha256sum | grep -q "^b469ae59a25eab1b9f47821cd405722d39429d0070e43144c70b5639697427c1 "
echo "4318f2c36ce8854b7f827a437635eb272d001bf19c06e952ea5f964001b9481e  $dist/$new.json" | sha256sum -c -
cp "$dist/$old.zip" "$tmp/candidate.zip"
cat "$dist/RC63-recovery.patch.gz" "$dist"/RC63-part*.gz | gzip -dc | (cd "$tmp" && GIT_CEILING_DIRECTORIES="$(dirname "$PWD")" git apply --no-index --binary --include=candidate.zip -)
echo "e8e7f84fd08c65a2608a94dbaf6d77d7696aa13b161214fd19ef3096b3c92fc5  $tmp/candidate.zip" | sha256sum -c -
mv "$tmp/candidate.zip" "$tmp/$new.zip"
cp "$dist/$new".{files.json,json,pub,zip.sha256} "$tmp/"
python3 scripts/personal-manifest.py "$tmp" fa496070901ec5c5b017a27304801bd04184e803 --verify
mv "$tmp/$new".* "$out/"
rmdir "$tmp"
echo "UNSIGNED: $out/$new.zip"
