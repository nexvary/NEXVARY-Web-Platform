#!/usr/bin/env bash
set -euo pipefail
# Run from a clean checkout after npm ci && npm run build.
root=$(pwd)
out=${1:-"$root/artifacts"}
mkdir -p "$out"
out=$(cd "$out" && pwd)
test ! -e "$out/NEXVARY-ME-1.0.0-rc.6.42.sig" || exit 1
stage=$(mktemp -d "$out/stage.XXXXXXXX")
app="$stage/nexvary_me"
web="$stage/public_html"
mkdir -p "$app" "$web" "$app/bootstrap/cache" "$app/storage/"{app/private,framework/sessions,framework/views,framework/cache/data,logs}
git archive HEAD app bootstrap config database/migrations database/personal lang resources routes artisan composer.json composer.lock .env.personal.example | tar -x -C "$app"
git archive HEAD public | tar -x --strip-components=1 -C "$web"
cp -R public/build "$web/"
mkdir -p "$app/public"
cp -R public/build "$app/public/"
cp docs/personal-site/DEPLOYMENT.md "$stage/INSTALL.md"
(cd "$app" && "${COMPOSER_BIN:-composer}" install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts)
python3 - "$web/index.php" "$app" <<'PY'
from pathlib import Path
import sys,json
index=Path(sys.argv[1])
source=index.read_text()
assert source.count("__DIR__.'/../")==3
index.write_text(source.replace("__DIR__.'/../","__DIR__.'/../nexvary_me/"))
app=Path(sys.argv[2])
assert not json.loads((app/'vendor/composer/installed.json').read_text())['dev']
assert not (app/'.env').exists()
assert not list(app.glob('database/*.sqlite*'))
PY
name=NEXVARY-ME-1.0.0-rc.6.42.zip
cp scripts/me-update.py scripts/me-vault.php app/Support/PersonalRelease.php "$app/"
(cd "$stage" && zip -qr "$name" nexvary_me public_html INSTALL.md && mv "$name" "$out/")
(cd "$out" && sha256sum "$name" > "$name.sha256" && sha256sum -c "$name.sha256")
python3 scripts/personal-manifest.py "$out" "$(git rev-parse HEAD)"
echo "UNSIGNED candidate. Protected publisher signature required."
