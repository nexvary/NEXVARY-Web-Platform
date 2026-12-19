#!/usr/bin/env bash
# Local review only. Reference screenshot includes the 56px browser toolbar.
set -euo pipefail
ref=$(realpath "${1:?Pass the 1536x864 original full screenshot}")
render=$(realpath "${2:-docs/personal-site/screens/en-1536.png}")
dest=$(mktemp -d "${TMPDIR:-/tmp}/personal-review.XXXXXXXX")
[[ $(identify -format '%wx%h' "$ref") == 1536x864 ]]
[[ $(identify -format '%w' "$render") == 1536 ]]
convert "$ref" -crop 1536x808+0+56 +repage -alpha off "$dest/reference.png"
convert "$render" -crop 1536x808+0+0 +repage -alpha off "$dest/render.png"
composite -blend 50 "$dest/reference.png" "$dest/render.png" "$dest/overlay.png"
# Exclude private project data, profile identifiers and their placeholder text.
for name in reference render; do
  convert "$dest/$name.png" -fill black -draw 'rectangle 46,538 1492,615 rectangle 389,626 1492,678' "$dest/$name-masked.png"
done
for suffix in '' '-masked'; do
  status=0
  compare -metric RMSE "$dest/reference$suffix.png" "$dest/render$suffix.png" "$dest/difference$suffix.png" 2>"$dest/metric$suffix.txt" || status=$?
  [[ $status -le 1 ]] || exit "$status"
  printf '%s RMSE %s\n' "${suffix:-full}" "$(cat "$dest/metric$suffix.txt")"
done
echo "$dest"
