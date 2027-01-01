<?php

namespace App\Support\Api;

/**
 * OpenAPI 3.1 description of /api/v1, served at /api/v1/openapi.json.
 * Keep in step with routes/api.php: a test fails if a route is missing here.
 */
final class OpenApi
{
    public const VERSION = '1.0.0';

    public function document(): array
    {
        return [
            'openapi' => '3.1.0',
            'info' => [
                'title' => config('app.name').' public API',
                'version' => self::VERSION,
                'description' => implode("\n\n", [
                    'Read-only public API for certificate/report and product video lookups and the blog. '
                    .'Only published records and approved public fields are returned.',
                    'Every success body has a `data` key (lists also have `links` and `meta`). '
                    .'Every error body is `{"error": {"code", "message", "fields"?}}`.',
                    'Rate limits: 30 requests/minute per IP for search, certificates and videography; '
                    .'120/minute for everything else. Exceeding them returns 429 with a `Retry-After` header.',
                    'Certificate and videography endpoints return 404 on the live site until public search is switched on.',
                ]),
            ],
            'servers' => [['url' => url('/api/v1')]],
            'tags' => [
                ['name' => 'Records', 'description' => 'Certificates/reports and product videos'],
                ['name' => 'Blog'],
                ['name' => 'Meta'],
            ],
            'paths' => [
                '/' => ['get' => $this->op('Meta', 'API information', null, ['200' => $this->ok(['type' => 'object'])])],
                '/openapi.json' => ['get' => $this->op('Meta', 'This document', null, ['200' => ['description' => 'OpenAPI document']])],
                '/search' => ['get' => $this->op('Records', 'Find certificates/videos by code',
                    'Spaces and separators in all-digit codes are ignored and letters are upper-cased. '
                    .'Returns every published match (normally 0 or 1; 2 if a certificate and a video share a code). '
                    .'An empty `matches` list means no matching public record.',
                    ['200' => $this->ok(['$ref' => '#/components/schemas/SearchResult']), '422' => $this->err(), '429' => $this->err()],
                    [$this->query('code', 'Certificate number or video code, e.g. 2026082219 or V2026082201', true)],
                )],
                '/certificates/{code}' => ['get' => $this->op('Records', 'A published certificate/report',
                    'Old codes (after a code change) return the record under its current `code`.',
                    ['200' => $this->ok(['$ref' => '#/components/schemas/Certificate']), '404' => $this->err(), '429' => $this->err()],
                    [$this->path('code', 'Certificate ID (the file name, any format)')],
                )],
                '/videography/{code}' => ['get' => $this->op('Records', 'A published product video', null,
                    ['200' => $this->ok(['$ref' => '#/components/schemas/Video']), '404' => $this->err(), '429' => $this->err()],
                    [$this->path('code', 'Video code, e.g. V2026082201')],
                )],
                '/blog/posts' => ['get' => $this->op('Blog', 'Published posts, newest first', null,
                    ['200' => $this->okList(['$ref' => '#/components/schemas/BlogPostSummary']), '404' => $this->err(), '422' => $this->err()],
                    [
                        $this->query('page', 'Page number (from 1)', type: 'integer'),
                        $this->query('per_page', 'Posts per page, 1–50 (default 12)', type: 'integer'),
                        $this->query('category', 'Category slug (404 if unknown)'),
                        $this->query('tag', 'Tag slug (404 if unknown)'),
                    ],
                )],
                '/blog/posts/{slug}' => ['get' => $this->op('Blog', 'One published post with its body',
                    'Old slugs return the post under its current `slug`. `body_html` is sanitised HTML.',
                    ['200' => $this->ok(['$ref' => '#/components/schemas/BlogPost']), '404' => $this->err()],
                    [$this->path('slug', 'Post slug')],
                )],
                '/blog/categories' => ['get' => $this->op('Blog', 'Categories that have published posts', null,
                    ['200' => $this->ok(['type' => 'array', 'items' => ['$ref' => '#/components/schemas/BlogCategory']])])],
                '/blog/tags' => ['get' => $this->op('Blog', 'Tags that have published posts', null,
                    ['200' => $this->ok(['type' => 'array', 'items' => ['$ref' => '#/components/schemas/BlogTag']])])],
            ],
            'components' => ['schemas' => $this->schemas()],
        ];
    }

    private function schemas(): array
    {
        $str = ['type' => 'string'];
        $nStr = ['type' => ['string', 'null']];
        $nInt = ['type' => ['integer', 'null']];
        $url = ['type' => 'string', 'format' => 'uri'];
        $obj = fn (array $props, ?array $required = null) => ['type' => 'object', 'properties' => $props, 'required' => $required ?? array_keys($props)];
        $nullable = fn (string $ref) => ['oneOf' => [['$ref' => "#/components/schemas/{$ref}"], ['type' => 'null']]];

        return [
            'Error' => $obj(['error' => $obj([
                'code' => ['type' => 'string', 'enum' => ['bad_request', 'unauthenticated', 'forbidden', 'not_found', 'method_not_allowed', 'validation_failed', 'too_many_requests', 'server_error', 'unavailable']],
                'message' => $str,
                'fields' => ['type' => 'object', 'additionalProperties' => ['type' => 'array', 'items' => $str], 'description' => 'Only for validation_failed'],
            ], ['code', 'message'])]),
            'SearchResult' => $obj([
                'query' => ['type' => 'string', 'description' => 'The code as it was looked up (normalised)'],
                'matches' => ['type' => 'array', 'items' => $obj([
                    'type' => ['type' => 'string', 'enum' => ['certificate', 'video']],
                    'code' => $str, 'label' => $str, 'api_url' => $url, 'web_url' => $url,
                ])],
            ]),
            'Detail' => $obj(['key' => $str, 'label' => $str, 'value' => ['type' => 'string', 'description' => 'Includes the unit where one is set, e.g. "4.3 g"']]),
            'Image' => $obj([
                'url' => $url, 'width' => $nInt, 'height' => $nInt, 'alt' => $str,
                'sources' => ['type' => 'array', 'items' => $obj(['url' => $url, 'width' => ['type' => 'integer'], 'height' => ['type' => 'integer']])],
            ]),
            'Certificate' => $obj([
                'type' => ['const' => 'certificate'],
                'code' => $str,
                'issue_date' => ['type' => ['string', 'null'], 'format' => 'date'],
                'details' => ['type' => 'array', 'items' => ['$ref' => '#/components/schemas/Detail'], 'description' => 'Public fields only, in display order'],
                'report' => ['oneOf' => [$obj(['url' => $url, 'mime_type' => $str, 'size_bytes' => ['type' => 'integer']]), ['type' => 'null']], 'description' => 'Null when the report is not public'],
                'image' => $nullable('Image'),
                'terms' => $nStr,
                'web_url' => $url,
            ]),
            'Video' => $obj([
                'type' => ['const' => 'video'],
                'code' => $str,
                'video_id' => ['type' => ['string', 'null'], 'description' => 'CIL Video ID ("0" is a valid value)'],
                'title' => $str,
                'description' => $nStr,
                'details' => ['type' => 'array', 'items' => ['$ref' => '#/components/schemas/Detail']],
                'video' => ['oneOf' => [$obj(['url' => $url, 'mime_type' => $str, 'width' => $nInt, 'height' => $nInt, 'duration_seconds' => ['type' => ['number', 'null']]]), ['type' => 'null']]],
                'poster_url' => ['type' => ['string', 'null'], 'format' => 'uri'],
                'terms' => $nStr,
                'certificate' => ['oneOf' => [$obj(['code' => $str, 'api_url' => $url, 'web_url' => $url]), ['type' => 'null']], 'description' => 'Published certificate matching the Certification ID, if any'],
                'web_url' => $url,
            ]),
            'BlogPostSummary' => $obj($summary = [
                'slug' => $str, 'title' => $str, 'summary' => $str,
                'published_at' => ['type' => 'string', 'format' => 'date-time'],
                'updated_at' => ['type' => 'string', 'format' => 'date-time'],
                'reading_minutes' => $nInt,
                'author' => ['oneOf' => [$obj(['name' => $str]), ['type' => 'null']]],
                'categories' => ['type' => 'array', 'items' => $obj(['slug' => $str, 'name' => $str])],
                'featured_image' => $nullable('Image'),
                'api_url' => $url, 'web_url' => $url,
            ]),
            'BlogPost' => $obj([
                ...$summary,
                'tags' => ['type' => 'array', 'items' => $obj(['slug' => $str, 'name' => $str])],
                'body_html' => $str,
                'seo' => $obj(['title' => $str, 'description' => $str, 'canonical_url' => $url, 'noindex' => ['type' => 'boolean']]),
            ]),
            'BlogCategory' => $obj(['slug' => $str, 'name' => $str, 'description' => $nStr, 'post_count' => ['type' => 'integer'], 'web_url' => $url]),
            'BlogTag' => $obj(['slug' => $str, 'name' => $str, 'post_count' => ['type' => 'integer'], 'web_url' => $url]),
            'PageLinks' => $obj(['first' => $nStr, 'last' => $nStr, 'prev' => $nStr, 'next' => $nStr]),
            'PageMeta' => $obj([
                'current_page' => ['type' => 'integer'], 'last_page' => ['type' => 'integer'],
                'per_page' => ['type' => 'integer'], 'total' => ['type' => 'integer'],
                'from' => $nInt, 'to' => $nInt,
            ], ['current_page', 'last_page', 'per_page', 'total']),
        ];
    }

    private function op(string $tag, string $summary, ?string $description, array $responses, array $parameters = []): array
    {
        return array_filter([
            'tags' => [$tag],
            'summary' => $summary,
            'description' => $description,
            'parameters' => $parameters ?: null,
            'responses' => $responses,
        ], fn ($v) => $v !== null);
    }

    private function ok(array $data): array
    {
        return ['description' => 'OK', 'content' => ['application/json' => ['schema' => [
            'type' => 'object', 'properties' => ['data' => $data], 'required' => ['data'],
        ]]]];
    }

    private function okList(array $item): array
    {
        return ['description' => 'OK (paginated)', 'content' => ['application/json' => ['schema' => [
            'type' => 'object',
            'properties' => [
                'data' => ['type' => 'array', 'items' => $item],
                'links' => ['$ref' => '#/components/schemas/PageLinks'],
                'meta' => ['$ref' => '#/components/schemas/PageMeta'],
            ],
            'required' => ['data', 'links', 'meta'],
        ]]]];
    }

    private function err(): array
    {
        return ['description' => 'Error', 'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/Error']]]];
    }

    private function query(string $name, string $description, bool $required = false, string $type = 'string'): array
    {
        return ['name' => $name, 'in' => 'query', 'required' => $required, 'description' => $description, 'schema' => ['type' => $type]];
    }

    private function path(string $name, string $description): array
    {
        return ['name' => $name, 'in' => 'path', 'required' => true, 'description' => $description, 'schema' => ['type' => 'string']];
    }
}
