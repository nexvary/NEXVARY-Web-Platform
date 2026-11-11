#!/usr/bin/env bash
set -euo pipefail
# Use the standard Ubuntu mirror if the hosted runner's Azure alias is unavailable.
# Preserve signed package verification; install dependencies only when actually missing.
prepare_apt() {
  for source in /etc/apt/sources.list /etc/apt/sources.list.d/ubuntu.sources; do
    if [ -f "$source" ]; then sudo sed -i 's|azure.archive.ubuntu.com|archive.ubuntu.com|g' "$source"; fi
  done
  sudo apt-get -o Acquire::Retries=3 -o Acquire::http::Timeout=20 -o Acquire::https::Timeout=20 update -qq
}
case "${1:-}" in
  apache)
    if ! command -v apache2 >/dev/null; then prepare_apt; sudo apt-get install -y -qq apache2; fi
    apache2 -v
    ;;
  browser)
    npx playwright install chromium
    probe='import { chromium } from "@playwright/test"; const browser = await chromium.launch(); await browser.close();'
    if ! node --input-type=module -e "$probe"; then
      prepare_apt
      npx playwright install-deps chromium
      node --input-type=module -e "$probe"
    fi
    ;;
  *) echo 'Expected apache or browser' >&2; exit 2 ;;
esac
