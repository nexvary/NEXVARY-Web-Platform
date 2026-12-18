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
echo "8d1aeb3c29e232289502094f9effd2367e2f97473cbe6549ee34bc4ddaf8be03  $dist/RC63-recovery.patch.gz" | sha256sum -c -
echo "fce72c11ebd52e154c023e76293aecfd9f472cb37eb1c1be480e7ba9d62b407b  $dist/$new.json" | sha256sum -c -
cp "$dist/$old.zip" "$tmp/candidate.zip"
gzip -dc "$dist/RC63-recovery.patch.gz" | (cd "$tmp" && GIT_CEILING_DIRECTORIES="$(dirname "$PWD")" git apply --no-index --binary --include=candidate.zip -)
echo "6ee54590e6bbacbfc51cd2914669bbf959a66a445214b7a0fa2d2a4ea2aa091a  $tmp/candidate.zip" | sha256sum -c -
mv "$tmp/candidate.zip" "$tmp/$new.zip"
cp "$dist/$new".{files.json,json,pub,zip.sha256} "$tmp/"
python3 scripts/personal-manifest.py "$tmp" c71c4f4dd34e925834b2290737ce7a15b1ea68e2 --verify
mv "$tmp/$new".* "$out/"
rmdir "$tmp"
echo "UNSIGNED: $out/$new.zip"
