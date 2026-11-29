#!/usr/bin/env bash
# Runs the test suite (php artisan test can't find PHPUnit with the relocated vendor dir).
cd "$(dirname "$0")/.." || exit 1
# macOS writes ._* metadata files on exFAT; PHPUnit would try to load ._SomethingTest.php.
find app tests database routes config -name '._*' -delete 2>/dev/null
exec php "${CIL_VENDOR_DIR:-$HOME/.cil-india-deps/vendor}/bin/phpunit" "$@"
