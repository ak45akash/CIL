# CIL India website — working notes

Laravel 13 + Filament 5 + Tailwind 4 + Alpine. Spec: `../CIL_India_Updated_Development_Prompt.md`.

## Local setup quirks (project lives on an exFAT drive)

- exFAT has no symlinks and macOS writes `._*` files, so Composer cannot install into `vendor/`.
  The real vendor dir is `~/.cil-india-deps/vendor`; `vendor/autoload.php` is a shim copied from
  `dev/vendor-shim.php`. Run Composer only via `bash dev/composer.sh …`. First-time setup: `bash dev/setup.sh`.
- Tests: `bash dev/test.sh` (not `php artisan test`). Tests use the `cil_india_test` MySQL database.
  The script deletes `._*` files first: PHPUnit would otherwise load `._FooTest.php` metadata files.
- Never run DDL (`Schema::create`) inside a test: MySQL commits implicitly and breaks RefreshDatabase.
  Test-only tables go in `tests/Fixtures/migrations` (loaded by AppServiceProvider in unit tests).
- Dev server: `bash dev/serve.sh` (raises PHP upload limits; `php artisan serve` caps uploads at 2 MB).
- Admin theme `resources/css/filament/admin/theme.css` imports Filament via the `filament-vendor` Vite alias.
- The in-app browser preview cannot read the T7 volume (macOS removable-volume permission).
- npm: `npm install --no-bin-links`; build with `node node_modules/vite/bin/vite.js build`.
- No `storage:link` (symlinks unsupported). Media will be served through controllers.
- Local MySQL: `docker compose up -d` (port 33061).
- Production deploys use a normal `vendor/` dir; none of the above applies there.

## Media library

- Originals live on the private `media` disk, byte-for-byte, with SHA-256; addressed publicly only by UUID
  through `MediaController` (`/media/{uuid}/{variant}`). Staff previews use signed URLs.
- All changes go through `app/Actions/Media/*` (store, replace, trash/restore/purge).
- Models that reference media implement `App\Contracts\UsesMedia` + `TracksMediaUsage`; files in use
  cannot be trashed, and replacing warns when used in published content.
- Forms pick media with `App\Filament\Forms\Components\MediaPicker`; public pages render with
  `<x-media.image>` / `<x-media.video>`.
- No video transcoding yet (hosting unconfirmed); FFmpeg is used only for metadata and poster frames.

## Blog

- Body is TipTap JSON (`RichEditor::json()`), rendered by `App\Support\Blog\BlogContent::html()`:
  Filament's renderer sanitises everything; our custom blocks (`App\Support\RichContent\*Block`)
  render through escaped Blade and only use public library media.
- Status is draft | published | archived; "scheduled" = published with a future `published_at`
  (visible via `BlogPost::visible()`, no cron needed). Status changes go through `BlogPublisher`.
- Editing a live post needs `blog.publish` as well as `blog.update` (BlogPostPolicy).
- Slug changes on published posts create 301 redirects (`blog_post_slug_redirects`).
- In Livewire tests pass RichEditor state as a JSON string; nested arrays get set key by key.

## Website pages, settings, contact

- Fixed pages (`config('cil.pages')`: home, about, reports, videography, contact) are `SitePage` rows,
  created by `SitePagesSeeder` (never overwrites). Content = hero fields + builder `sections`
  (`App\Support\Pages\PageSections`, one Blade view per type in `components/sections/`).
- Edits save to `draft`; `SitePageEditor` publishes (pages.publish) or discards. Signed preview route.
- Starter copy is neutral placeholder text: CIL must supply approved copy before launch.
- Contact details/social links live in `SiteSettings` (admin: System → Site settings, system.settings).
- Contact form: honeypot + encrypted timestamp + `throttle:contact`; spam gets a fake success.
  Enquiries saved always; emailed only if `enquiry_notify_email` is set.
- `CIL_SEARCH_ENABLED=false` hides search UI in production until the records phase.

## Dashboard, health, SEO

- Dashboard widgets (`app/Filament/Widgets`) show real counts only, gated per permission; non-lazy.
- `HealthChecks` runs live checks; anything unmeasurable reports "unknown" (e.g. backups, cron
  before its first heartbeat). Errors are summarised from the local log with emails/paths/IPs redacted.
- Server needs cron: `* * * * * cd /path && php artisan schedule:run` (heartbeat, activity log
  cleanup, failed-job pruning; see routes/console.php).
- `SeoChecklist` = explainable pass/warn/fail/info checks per page/post (not a ranking score).
- `/robots.txt` blocks everything outside production (override `CIL_ALLOW_INDEXING`); `/sitemap.xml`
  lists indexable pages, live posts (no noindex, no external canonical) and categories.

## Access control

- Permission catalogue: `app/Support/Access/Permissions.php`. Roles: `app/Enums/StaffRole.php`.
  Re-run `php artisan db:seed --class=RolesAndPermissionsSeeder` after changes (idempotent).
- No `Gate::before` bypass: Super Admin holds every permission explicitly, so policies always run.
- Last active Super Admin is protected by `SuperAdminGuard` (transaction + row lock).
- Staff changes go through `app/Actions/Staff/*`, never direct model edits from the UI.
- Only Super Admins change roles/permissions, and never on their own account.
