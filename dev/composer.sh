#!/usr/bin/env bash
# Local-dev wrapper: the project lives on an exFAT drive (no symlinks, AppleDouble ._ files),
# so Composer's vendor dir is kept on the internal disk. See dev/README.md.
export COMPOSER_VENDOR_DIR="${CIL_VENDOR_DIR:-$HOME/.cil-india-deps/vendor}"
export COPYFILE_DISABLE=1
cd "$(dirname "$0")/.." || exit 1
mkdir -p "$COMPOSER_VENDOR_DIR"
composer "$@" 2>&1 | grep -v 'E_STRICT is deprecated'
exit "${PIPESTATUS[0]}"
