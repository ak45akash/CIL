<?php

namespace Tests\Feature\Api;

use App\Actions\Certificates\CertificateManager;
use App\Actions\Videography\VideographyManager;
use App\Enums\BlogPostStatus;
use App\Models\Blog\BlogCategory;
use App\Models\Blog\BlogPost;
use App\Models\Certificates\Certificate;
use App\Models\Videography\VideographyItem;
use Carbon\CarbonImmutable;
use Database\Seeders\CertificateFieldsSeeder;
use Illuminate\Support\Facades\Route;
use Tests\Feature\Videography\VideographyTestCase;

class PublicApiTest extends VideographyTestCase
{
    private int $refs = 0;

    private int $videoRefs = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CertificateFieldsSeeder::class);
        config(['cil.search_enabled' => true]);
    }

    private function certificate(array $data = [], bool $publish = true): Certificate
    {
        $manager = app(CertificateManager::class);
        $c = $manager->create($this->admin, [
            'details' => ['article' => 'Ring', 'gross_weight' => '4.3', 'client_name' => 'Secret Jewellers'],
            'reference' => 'JOB-'.++$this->refs, 'internal_notes' => 'staff only note', ...$data,
        ], null, '20260822'.str_pad((string) $this->refs, 2, '0', STR_PAD_LEFT));

        return $publish ? $manager->publish($this->admin, $c) : $c;
    }

    private function video(array $data = [], bool $publish = true): VideographyItem
    {
        $manager = app(VideographyManager::class);
        $item = $manager->create($this->admin, [
            'video_media_id' => $this->uploadVideo()->id,
            'details' => ['article' => 'Pendant', 'firm_name' => 'Chauhan Sons'],
            'internal_notes' => 'staff only note', ...$data,
        ], null, 'V20260822'.str_pad((string) ++$this->videoRefs, 2, '0', STR_PAD_LEFT));

        return $publish ? $manager->publish($this->admin, $item) : $item;
    }

    private function blogPost(string $title, BlogPostStatus $status = BlogPostStatus::Published, $publishedAt = null): BlogPost
    {
        $post = new BlogPost(['title' => $title, 'body' => ['type' => 'doc', 'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => "Body of {$title}"]]]]], 'author_id' => $this->admin->id]);
        $post->status = $status;
        $post->published_at = $publishedAt ?? ($status === BlogPostStatus::Published ? now()->subDay() : null);
        $post->save();

        return $post;
    }

    public function test_search_returns_matches_in_the_standard_envelope(): void
    {
        $c = $this->certificate();

        $this->getJson('/api/v1/search?code=2026%200822%2001')->assertOk()
            ->assertExactJson(['data' => ['query' => $c->code, 'matches' => [[
                'type' => 'certificate', 'code' => $c->code, 'label' => "Certificate / report {$c->code}",
                'api_url' => route('api.v1.certificates.show', $c->code),
                'web_url' => url('/').'?s='.$c->code, // canonical printed-QR address
            ]]]]);

        $this->getJson('/api/v1/search?code=1999010101')->assertOk()->assertJsonPath('data.matches', []);
        $this->getJson('/api/v1/search')->assertStatus(422)
            ->assertJsonPath('error.code', 'validation_failed')
            ->assertJsonStructure(['error' => ['code', 'message', 'fields' => ['code']]]);
    }

    public function test_certificate_endpoint_exposes_only_public_fields(): void
    {
        $report = $this->upload($this->pdf(), 'report.pdf');
        $c = $this->certificate(['report_media_id' => $report->id]);

        $response = $this->getJson("/api/v1/certificates/{$c->code}")->assertOk()
            ->assertJsonPath('data.type', 'certificate')
            ->assertJsonPath('data.issue_date', '2026-08-22')
            ->assertJsonPath('data.report.url', route('records.certificate.report', $c->code))
            ->assertJsonPath('data.report.mime_type', 'application/pdf')
            ->assertJsonFragment(['key' => 'gross_weight', 'label' => 'Gross weight', 'value' => '4.3 g']);

        $json = $response->getContent();
        foreach (['Secret Jewellers', 'JOB-', 'staff only note', $report->uuid, 'internal_notes', 'created_by'] as $secret) {
            $this->assertStringNotContainsString($secret, $json);
        }
    }

    public function test_video_endpoint_respects_hidden_fields_and_keeps_video_id_zero(): void
    {
        $c = $this->certificate();
        $item = $this->video(['video_id' => '0', 'hidden_fields' => ['firm_name'], 'details' => ['article' => 'Pendant', 'firm_name' => 'Chauhan Sons', 'certification_id' => $c->code]]);

        $json = $this->getJson("/api/v1/videography/{$item->video_code}")->assertOk()
            ->assertJsonPath('data.video_id', '0')
            ->assertJsonPath('data.video.url', route('records.video.file', $item->video_code))
            ->assertJsonPath('data.certificate.code', $c->code)
            ->getContent();

        $this->assertStringNotContainsString('Chauhan Sons', $json);
        $this->assertStringNotContainsString('staff only note', $json);
    }

    public function test_unpublished_and_unknown_records_return_the_same_404(): void
    {
        $draft = $this->certificate(publish: false);
        $draftVideo = $this->video(publish: false);
        $expected = ['error' => ['code' => 'not_found', 'message' => 'No matching public record found.']];

        $this->getJson("/api/v1/certificates/{$draft->code}")->assertNotFound()->assertExactJson($expected);
        $this->getJson('/api/v1/certificates/1999010101')->assertNotFound()->assertExactJson($expected);
        $this->getJson("/api/v1/videography/{$draftVideo->video_code}")->assertNotFound()->assertExactJson($expected);
        $this->getJson('/api/v1/nothing-here')->assertNotFound()->assertJsonPath('error.code', 'not_found');
        $this->postJson('/api/v1/search')->assertStatus(405)->assertJsonPath('error.code', 'method_not_allowed');
    }

    public function test_old_certificate_codes_return_the_current_record(): void
    {
        $c = $this->certificate();
        $old = $c->code;
        app(CertificateManager::class)->changeCode($this->admin, $c, '2026082209', 'Typo');

        $this->getJson("/api/v1/certificates/{$old}")->assertOk()->assertJsonPath('data.code', '2026082209');
    }

    public function test_records_are_hidden_in_production_until_search_is_enabled(): void
    {
        $c = $this->certificate();
        config(['cil.search_enabled' => false]);
        $this->app->detectEnvironment(fn () => 'production');

        $this->getJson("/api/v1/certificates/{$c->code}")->assertNotFound();
        $this->getJson('/api/v1/blog/posts')->assertOk();
    }

    public function test_blog_lists_only_visible_posts_with_pagination_and_filters(): void
    {
        $news = BlogCategory::create(['name' => 'News', 'slug' => 'news']);
        $a = $this->blogPost('Alpha');
        $a->categories()->attach($news);
        $this->blogPost('Beta', publishedAt: now()->subDays(2));
        $this->blogPost('Draft one', BlogPostStatus::Draft);
        $this->blogPost('Scheduled one', BlogPostStatus::Published, now()->addDay());
        $this->blogPost('Archived one', BlogPostStatus::Archived);

        $this->getJson('/api/v1/blog/posts?per_page=1')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Alpha')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonStructure(['data' => [['slug', 'title', 'summary', 'published_at', 'author' => ['name'], 'categories', 'featured_image', 'api_url', 'web_url']], 'links', 'meta'])
            ->assertJsonMissingPath('data.0.body_html');

        $this->getJson('/api/v1/blog/posts?category=news')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.slug', $a->slug);
        $this->getJson('/api/v1/blog/posts?category=missing')->assertNotFound();
        $this->getJson('/api/v1/blog/posts?per_page=500')->assertStatus(422)->assertJsonPath('error.code', 'validation_failed');
        $this->getJson('/api/v1/blog/categories')->assertOk()->assertJsonPath('data.0.slug', 'news')->assertJsonPath('data.0.post_count', 1);
    }

    public function test_blog_post_detail_includes_sanitised_body_and_never_drafts(): void
    {
        $post = $this->blogPost('Alpha');
        $draft = $this->blogPost('Secret draft', BlogPostStatus::Draft);

        $this->getJson("/api/v1/blog/posts/{$post->slug}")->assertOk()
            ->assertJsonPath('data.slug', $post->slug)
            ->assertJsonPath('data.seo.canonical_url', $post->url())
            ->assertJsonMissingPath('data.author.email')
            ->assertSee('Body of Alpha');
        $this->getJson("/api/v1/blog/posts/{$draft->slug}")->assertNotFound();
    }

    public function test_record_lookups_are_rate_limited_with_json_errors(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->getJson('/api/v1/search?code=1999010101')->assertOk();
        }

        $this->getJson('/api/v1/search?code=1999010101')->assertStatus(429)
            ->assertJsonPath('error.code', 'too_many_requests')
            ->assertHeader('Retry-After');
    }

    public function test_openapi_document_covers_every_api_route(): void
    {
        $doc = $this->getJson('/api/v1/openapi.json')->assertOk()->assertJsonPath('openapi', '3.1.0')->json();

        $routes = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($r) => str_starts_with($r->uri(), 'api/v1'))
            ->map(fn ($r) => '/'.ltrim(substr($r->uri(), strlen('api/v1')), '/'));

        foreach ($routes as $path) {
            $this->assertArrayHasKey($path, $doc['paths'], "{$path} is missing from the OpenAPI document");
        }

        // Every $ref points at a defined schema.
        preg_match_all('~#/components/schemas/(\w+)~', json_encode($doc), $refs);
        foreach (array_unique($refs[1]) as $name) {
            $this->assertArrayHasKey($name, $doc['components']['schemas']);
        }

        $this->getJson('/api/v1')->assertOk()->assertJsonPath('data.documentation', route('api.v1.openapi'));
    }
}
