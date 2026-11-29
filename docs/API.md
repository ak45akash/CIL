# CIL India public API (v1)

Read-only JSON API for the future mobile app. The full machine-readable description
is served by the site itself at **`/api/v1/openapi.json`** (OpenAPI 3.1). Open it in any
OpenAPI viewer (Swagger Editor, Postman, Insomnia, Stoplight).

| Endpoint | What it returns |
| --- | --- |
| `GET /api/v1/search?code=…` | Published certificates/videos matching a code |
| `GET /api/v1/certificates/{code}` | One published certificate/report (public fields only) |
| `GET /api/v1/videography/{code}` | One published product video (public fields only) |
| `GET /api/v1/blog/posts` | Published posts, paginated (`page`, `per_page` ≤ 50, `category`, `tag`) |
| `GET /api/v1/blog/posts/{slug}` | One post with sanitised `body_html` |
| `GET /api/v1/blog/categories`, `/blog/tags` | Taxonomies that have published posts |

## Conventions

- Success: `{"data": …}`. Lists add `links` and `meta` (page numbers and totals).
- Errors: `{"error": {"code": "not_found", "message": "…", "fields": {…}}}`.
  `fields` appears only for `validation_failed`. Codes: `not_found`, `validation_failed`,
  `method_not_allowed`, `too_many_requests`, `server_error`, …
- Unknown, draft, archived and deleted records all give the same 404. That way the API
  never reveals which records exist.
- Rate limits per IP: 30/min for search, certificates and videography; 120/min otherwise.
  Over the limit: 429 with `Retry-After`.
- Files (reports, videos, posters, item images) are linked by URL; they are served through
  the website's record routes and stop working when a record is unpublished.
- Certificate/videography endpoints answer 404 in production until `CIL_SEARCH_ENABLED=true`.
- No authentication: there are no staff endpoints yet. Add them only when the app's
  requirements are agreed (then use Laravel Sanctum tokens).

## For developers

Business rules live in shared services used by both the website and the API:
`App\Support\Records\RecordLookup` and `App\Support\Blog\BlogQueries`. Controllers are in
`app/Http/Controllers/Api/V1`, JSON shapes in `app/Http/Resources/Api/V1`, the error format in
`App\Support\Api\ApiErrors`, and the OpenAPI document in `App\Support\Api\OpenApi`. A test fails
when a route is missing from the document.
