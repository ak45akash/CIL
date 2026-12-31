<?php

namespace Tests\Feature\System;

use App\Enums\BlogPostStatus;
use App\Enums\StaffRole;
use App\Models\Blog\BlogPost;
use App\Models\Site\SitePage;
use App\Support\Health\ErrorLogSummary;
use App\Support\Health\HealthChecks;
use App\Support\Seo\SeoCheck;
use App\Support\Seo\SeoChecklist;
use Database\Seeders\SitePagesSeeder;
use Illuminate\Support\Facades\Cache;
use Tests\Feature\Blog\BlogTestCase;

class SeoAndHealthTest extends BlogTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SitePagesSeeder::class);
    }

    private function check(array $checks, string $key): SeoCheck
    {
        return collect($checks)->firstWhere('key', $key);
    }

    public function test_robots_blocks_crawlers_outside_production_and_points_to_sitemap_in_production(): void
    {
        $this->get('/robots.txt')->assertOk()->assertSee("Disallow: /\n", false)->assertDontSee('Sitemap:');

        config(['cil.allow_indexing' => true]);
        $this->get('/robots.txt')->assertSee('Disallow: /admin')->assertSee('Sitemap: '.url('/sitemap.xml'));
    }

    public function test_sitemap_lists_only_public_indexable_urls(): void
    {
        $this->makePost(['slug' => 'live-post'], BlogPostStatus::Published);
        $this->makePost(['slug' => 'hidden-post', 'noindex' => true], BlogPostStatus::Published);
        $this->makePost(['slug' => 'draft-post']);
        $this->makePost(['slug' => 'syndicated', 'canonical_url' => 'https://example.org/original'], BlogPostStatus::Published);
        SitePage::findByKey('videography')->forceFill(['noindex' => true])->save();

        $xml = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')->getContent();
        $this->assertNotFalse(simplexml_load_string($xml));

        $this->assertStringContainsString(url('/blog/live-post'), $xml);
        $this->assertStringContainsString(url('/about'), $xml);
        foreach (['hidden-post', 'draft-post', 'syndicated', '/videography'] as $absent) {
            $this->assertStringNotContainsString($absent, $xml);
        }
    }

    public function test_post_checklist_explains_problems(): void
    {
        $image = $this->upload($this->png(600, 400)); // no alt text, too small for sharing
        $post = $this->makePost([
            'title' => 'Hi',
            'featured_media_id' => $image->id,
            'body' => $this->doc($this->paragraph(str_repeat('word ', 350))),
        ], BlogPostStatus::Published);

        $checks = app(SeoChecklist::class)->forPost($post);

        $this->assertSame('warn', $this->check($checks, 'title')->status);
        $this->assertSame('warn', $this->check($checks, 'description')->status);
        $this->assertSame('warn', $this->check($checks, 'headings')->status, 'long article without subheadings');
        $this->assertStringContainsString('Featured image', $this->check($checks, 'alt')->message);
        $this->assertStringContainsString('600×400', $this->check($checks, 'social')->message);
        $this->assertSame('pass', $this->check($checks, 'content')->status);
        $this->assertSame('pass', $this->check($checks, 'sitemap')->status);
        $this->assertSame('info', $this->check($checks, 'indexing')->status, 'non-production blocks crawlers on purpose');
    }

    public function test_well_prepared_post_passes(): void
    {
        $image = $this->upload($this->png(1600, 900), attributes: ['alt_text' => 'Round brilliant diamond on a white background']);
        $post = $this->makePost([
            'title' => 'How to read a diamond grading report',
            'seo_title' => 'How to read a diamond grading report',
            'meta_description' => 'A plain-English guide to the sections of a diamond report: cut, colour, clarity, carat weight and what each grade means for you.',
            'featured_media_id' => $image->id,
            'body' => $this->doc(
                ['type' => 'heading', 'attrs' => ['level' => 2], 'content' => [['type' => 'text', 'text' => 'Colour']]],
                $this->paragraph(str_repeat('detail ', 320)),
            ),
        ], BlogPostStatus::Published);

        $summary = SeoChecklist::summary(app(SeoChecklist::class)->forPost($post));
        $this->assertSame($summary['total'], $summary['passed']);
        $this->assertSame(0, $summary['problems'] + $summary['warnings']);
    }

    public function test_page_checklist_and_admin_screens(): void
    {
        $checks = app(SeoChecklist::class)->forPage(SitePage::findByKey('about'));
        $this->assertSame('pass', $this->check($checks, 'headings')->status);
        $this->assertSame('warn', $this->check($checks, 'social')->status, 'no image yet: shares fall back to the CIL mark');

        $this->actingAs($this->staff(StaffRole::BlogEditor))->get('/admin/seo')->assertOk()->assertSee('About us')->assertSee('not a Google ranking score');
        $this->actingAs($this->staff(StaffRole::MediaManager))->get('/admin/seo')->assertForbidden();
    }

    public function test_health_checks_report_real_state_and_unknowns(): void
    {
        $results = collect(app(HealthChecks::class)->run())->keyBy(fn ($r) => $r->group.'/'.$r->label);

        $this->assertSame('ok', $results['Database/Connection']->status);
        $this->assertSame('ok', $results['Database/Migrations']->status);
        $this->assertSame('ok', $results['Storage/Media storage']->status);
        $this->assertSame('unknown', $results['Scheduler (cron)/Scheduled tasks']->status);
        $this->assertSame('unknown', $results['Backups/Backups']->status);
        $this->assertSame('unknown', $results['Email/Outgoing email']->status, 'array mailer in tests = not configured');

        Cache::forever(HealthChecks::HEARTBEAT_KEY, now()->subMinute()->timestamp);
        $this->assertSame('ok', collect(app(HealthChecks::class)->run())->firstWhere('label', 'Scheduled tasks')->status);

        Cache::forever(HealthChecks::HEARTBEAT_KEY, now()->subHour()->timestamp);
        $this->assertSame('warning', collect(app(HealthChecks::class)->run())->firstWhere('label', 'Scheduled tasks')->status);
    }

    public function test_production_misconfiguration_is_flagged(): void
    {
        $this->app['env'] = 'production';
        config(['app.debug' => true, 'app.url' => 'http://cil.example', 'session.secure' => false]);

        $results = collect(app(HealthChecks::class)->run())->keyBy('label');
        $this->assertSame('problem', $results['Debug mode']->status);
        $this->assertSame('problem', $results['HTTPS']->status);
        $this->assertSame('warning', $results['Secure cookies']->status);
    }

    public function test_error_summary_redacts_sensitive_details(): void
    {
        $log = storage_path('logs/health-test.log');
        config(['logging.default' => 'health_test', 'logging.channels.health_test' => ['driver' => 'single', 'path' => $log]]);
        file_put_contents($log, implode("\n", [
            '['.now()->subHours(2)->format('Y-m-d H:i:s').'] testing.ERROR: Login failed for priya@example.com from 10.0.0.12 in /var/www/app/Http/Thing.php {"exception":"..."}',
            '['.now()->subHours(1)->format('Y-m-d H:i:s').'] testing.ERROR: Login failed for priya@example.com from 10.0.0.12 in /var/www/app/Http/Thing.php',
            '['.now()->subDays(3)->format('Y-m-d H:i:s').'] testing.ERROR: Old error',
            '['.now()->format('Y-m-d H:i:s').'] testing.INFO: Not an error',
        ]));

        $summary = (new ErrorLogSummary)->lastDay();
        @unlink($log);

        $this->assertSame(2, $summary['count']);
        $message = array_key_first($summary['messages']);
        $this->assertStringNotContainsString('priya@example.com', $message);
        $this->assertStringNotContainsString('10.0.0.12', $message);
        $this->assertStringNotContainsString('/var/www', $message);
        $this->assertSame(2, $summary['messages'][$message]);
    }

    public function test_health_page_and_dashboard_by_role(): void
    {
        $this->actingAs($this->admin)->get('/admin/health')->assertOk()->assertSee('Not configured')->assertSee('Backups');
        $this->actingAs($this->staff(StaffRole::Auditor))->get('/admin/health')->assertForbidden();
        $this->actingAs($this->staff(StaffRole::BlogEditor))->get('/admin/health')->assertForbidden();

        $this->makePost(['title' => 'Draft one']);
        $this->upload($this->png(400, 300));

        $this->actingAs($this->admin)->get('/admin')->assertOk()
            ->assertSee('Published blog posts')->assertSee('Media files')->assertSee('Active staff')
            ->assertSee('Needs attention')->assertSee('1 blog draft(s)')
            ->assertSee('Recent activity')->assertSee('Recent uploads');

        $this->actingAs($this->staff(StaffRole::BlogEditor))->get('/admin')->assertOk()
            ->assertSee('Published blog posts')->assertDontSee('Active staff')->assertDontSee('Recent activity');
    }
}
