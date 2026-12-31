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

## Certificates

- Codes `YYYYMMDDNN` via `App\Support\Certificates\CertificateCode`: date validated, daily sequence
  row locked (`certificate_daily_sequences`), used/alias codes skipped, unique index as final guard.
  Over 99/day is refused (`config/certificates.php` → `daily_overflow`), pending CIL's decision.
- All writes via `App\Actions\Certificates\CertificateManager` (create/update/publish/changeCode).
  Changing a code stores the old one in `certificate_aliases`. No hard deletes (codes never reused).
- Detail fields are rows in `certificate_fields` (Super Admin edits; `is_public` controls display).
  Starter list from `CertificateFieldsSeeder` is a placeholder until CIL confirms fields.
- CSV import (`CertificateImporter`): check → import; rows matched by code or reference; create mode
  skips existing (idempotent), update mode leaves blank cells unchanged; files referenced by exact
  media file name or media UUID; error CSV download; `import_runs` keeps history.
- Filament closures: parameters are injected BY NAME. Use `$query` (not `$q`) in table filter /
  modifyQueryUsing closures, or Filament passes an empty Builder.

## Videography

- Mirrors certificates: `VideographyItem`, `VideographyField` (+ per-video `hidden_fields`),
  `VideographyManager`, `VideographyImporter`, admin under Records → Videography.
- Public `video_code`: generated `V`+YYYYMMDD+NN (`config/videography.php`) or entered (letters,
  digits, hyphens; 10-digit codes refused so they never clash with certificate codes). Codes can
  only change before first publication. `video_id` (CIL's Video ID) is separate and may be "0".
- Certification ID is just a detail; `matchingCertificate()` links informationally only.
- Disclaimer: per-video `terms`, else Site settings → `videography_disclaimer` (blank until approved).
- Shared CSV import screen: `App\Filament\Concerns\RunsCsvImports` + `filament.imports.page`.
- Never use `Eloquent\Collection::except()` for array keys (it filters by primary key).
  `php artisan media:resync-usages` rebuilds media usage rows.

## Public search and result pages

- Canonical result address is `/?s=CODE` exactly as printed on QR codes: the page renders there with no
  redirect. `/verify` is the search page (`?code=` old links redirect to `/?s=CODE`); old
  `/certificate/{code}` and `/video/{code}` page addresses 301 to `/?s=CODE` (prefixes in
  `config('cil.records')` remain for file routes). `RecordController` renders, `PageController` serves `/?s=`.
- `App\Support\Records\RecordLookup` is the only lookup (reuse it for the API): published + not trashed only,
  certificate aliases resolve at `/?s=ALIAS` with canonical `/?s=CURRENT`, a code found in both modules
  shows a choice page (links add `&type=` only to disambiguate).
- Unknown / draft / archived / deleted all give the same "No matching public record found".
- Report, item image, video and poster files are served via record routes (`/certificate/{code}/report` etc.),
  so they stay private in the media library. `report_public` controls the report link.
- `RecordLookup::isLive()`: production 404s until `CIL_SEARCH_ENABLED=true`; always on elsewhere.
- Result pages are noindex unless `CIL_INDEX_RESULT_PAGES=true`. Throttles: `records` 30/min, `record-files` 600/min.
- Old QR links: add regex rules to `cil.records.legacy_links` (global `RedirectLegacyLinks` middleware) once CIL
  sends samples; the new public URLs must not change after launch.

## Public API (`/api/v1`, routes/api.php)

- Read-only, no auth. Overview in `docs/API.md`; OpenAPI in `App\Support\Api\OpenApi` (served at
  `/api/v1/openapi.json`). A test fails if a route is missing from it: update both together.
- Success `{"data": …}` (+ `links`/`meta` for lists); every error via `App\Support\Api\ApiErrors`
  (`{"error": {code, message, fields?}}`), registered in bootstrap/app.php for `api/*`.
- Reuse `RecordLookup` / `BlogQueries`; never query records or posts directly in API controllers.
- Throttles: `api` 120/min, `api-records` 30/min. Record endpoints are behind `records.live`.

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
