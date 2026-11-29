#!/usr/bin/env bash
# One-time local setup on the exFAT drive. Safe to re-run.
set -e
cd "$(dirname "$0")/.."
mkdir -p vendor
cp dev/vendor-shim.php vendor/autoload.php
bash dev/composer.sh install --no-interaction
find . -name '._*' -not -path './node_modules/*' -delete 2>/dev/null || true
