# CIL India website — working notes

Laravel 13 + Filament 5 + Tailwind 4 + Alpine. Spec: `../CIL_India_Updated_Development_Prompt.md`.

## Local setup quirks (project lives on an exFAT drive)

- exFAT has no symlinks and macOS writes `._*` files, so Composer cannot install into `vendor/`.
  The real vendor dir is `~/.cil-india-deps/vendor`; `vendor/autoload.php` is a shim copied from
  `dev/vendor-shim.php`. Run Composer only via `bash dev/composer.sh …`. First-time setup: `bash dev/setup.sh`.
- Tests: `bash dev/test.sh` (not `php artisan test`). Tests use the `cil_india_test` MySQL database.
- npm: `npm install --no-bin-links`; build with `node node_modules/vite/bin/vite.js build`.
- No `storage:link` (symlinks unsupported). Media will be served through controllers.
- Local MySQL: `docker compose up -d` (port 33061).
- Production deploys use a normal `vendor/` dir; none of the above applies there.

## Access control

- Permission catalogue: `app/Support/Access/Permissions.php`. Roles: `app/Enums/StaffRole.php`.
  Re-run `php artisan db:seed --class=RolesAndPermissionsSeeder` after changes (idempotent).
- No `Gate::before` bypass: Super Admin holds every permission explicitly, so policies always run.
- Last active Super Admin is protected by `SuperAdminGuard` (transaction + row lock).
- Staff changes go through `app/Actions/Staff/*`, never direct model edits from the UI.
- Only Super Admins change roles/permissions, and never on their own account.
