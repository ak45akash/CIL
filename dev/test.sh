#!/usr/bin/env bash
# Runs the test suite (php artisan test can't find PHPUnit with the relocated vendor dir).
cd "$(dirname "$0")/.." || exit 1
exec php "${CIL_VENDOR_DIR:-$HOME/.cil-india-deps/vendor}/bin/phpunit" "$@"
