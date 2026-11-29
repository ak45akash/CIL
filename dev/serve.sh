#!/usr/bin/env bash
# Local dev server with upload limits large enough for media testing.
# (`php artisan serve` inherits php.ini, which defaults to 2 MB uploads.)
cd "$(dirname "$0")/.." || exit 1
VENDOR="${CIL_VENDOR_DIR:-$HOME/.cil-india-deps/vendor}"
PORT="${1:-8000}"
echo "Serving http://127.0.0.1:${PORT} (uploads up to 1 GB)"
cd public || exit 1  # Laravel's router script serves from the current directory
exec php -d upload_max_filesize=1024M -d post_max_size=1100M -d memory_limit=512M \
    -S "127.0.0.1:${PORT}" "$VENDOR/laravel/framework/src/Illuminate/Foundation/resources/server.php"
