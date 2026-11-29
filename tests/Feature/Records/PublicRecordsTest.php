<?php

namespace Tests\Feature\Records;

use App\Actions\Certificates\CertificateManager;
use App\Actions\Videography\VideographyManager;
use App\Models\Certificates\Certificate;
use App\Models\Videography\VideographyItem;
use Carbon\CarbonImmutable;
use Database\Seeders\CertificateFieldsSeeder;
use Database\Seeders\VideographyFieldsSeeder;
use Tests\Feature\Videography\VideographyTestCase;

class PublicRecordsTest extends VideographyTestCase
{
    private int $refs = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CertificateFieldsSeeder::class);
        config(['cil.search_enabled' => true]);
    }

    private function certificate(array $data = [], bool $publish = true, string $date = '2026-08-22'): Certificate
    {
        $manager = app(CertificateManager::class);
        $certificate = $manager->create($this->admin, [
            'details' => ['article' => 'Ring', 'client_name' => 'Secret Jewellers'],
            'reference' => 'JOB-991-'.++$this->refs,
            'internal_notes' => 'staff only note',
            ...$data,
        ], CarbonImmutable::parse($date));

        return $publish ? $manager->publish($this->admin, $certificate) : $certificate;
    }

    private function video(array $data = [], bool $publish = true, ?string $code = null): VideographyItem
    {
        $manager = app(VideographyManager::class);
        $item = $manager->create($this->admin, [
            'video_media_id' => $this->uploadVideo()->id,
            'details' => ['article' => 'Pendant', 'firm_name' => 'Chauhan Sons'],
            'internal_notes' => 'staff only note',
            ...$data,
        ], CarbonImmutable::parse('2026-08-22'), $code);

        return $publish ? $manager->publish($this->admin, $item) : $item;
    }

    public function test_search_opens_the_certificate_page_and_tolerates_spacing(): void
    {
        $c = $this->certificate();

        $this->get('/verify?code='.urlencode(' 2026 0822 01 '))->assertRedirect("/certificate/{$c->code}");
        $this->get('/verify?code=2026-08-22-01')->assertRedirect("/certificate/{$c->code}");

        $this->get("/certificate/{$c->code}")->assertOk()
            ->assertSee('2026082201')->assertSee('22 August 2026')->assertSee('Ring')
            ->assertDontSee('Secret Jewellers')->assertDontSee('JOB-991')->assertDontSee('staff only note')
            ->assertSee('noindex', false);
    }

    public function test_search_opens_the_video_page_with_only_public_fields(): void
    {
        $item = $this->video(['video_id' => '0', 'hidden_fields' => ['firm_name']]);

        $this->get('/verify?code='.strtolower($item->video_code))->assertRedirect("/video/{$item->video_code}");
        $this->get("/video/{$item->video_code}")->assertOk()
            ->assertSee('Pendant')->assertSee('Video ID')->assertSee(route('records.video.file', $item->video_code))
            ->assertDontSee('Chauhan Sons')->assertDontSee('staff only note');
        $this->get('/video/'.strtolower($item->video_code))->assertRedirect("/video/{$item->video_code}")->assertStatus(301);
    }

    public function test_unknown_draft_archived_and_deleted_records_all_look_the_same(): void
    {
        $draft = $this->certificate(publish: false);
        $archived = $this->certificate();
        app(CertificateManager::class)->archive($this->admin, $archived);
        $deleted = $this->certificate();
        $deleted->delete();
        $draftVideo = $this->video(publish: false, code: 'DRAFT-1');

        foreach (['1999010101', $draft->code, $archived->code, $deleted->code, 'DRAFT-1', '<script>', str_repeat('9', 80)] as $code) {
            $this->get('/verify?code='.urlencode($code))->assertOk()->assertSee('No matching public record found')->assertDontSee('<script>', false);
        }

        $this->get("/certificate/{$draft->code}")->assertNotFound()->assertSee('No matching public record found');
        $this->get("/video/{$draftVideo->video_code}")->assertNotFound();
        $this->get("/certificate/{$draft->code}/report")->assertNotFound();
        $this->get("/video/{$draftVideo->video_code}/file")->assertNotFound();
    }

    public function test_an_old_certificate_code_redirects_to_the_current_one(): void
    {
        $c = $this->certificate();
        $old = $c->code;
        app(CertificateManager::class)->changeCode($this->admin, $c, '2026082209', 'Typo on the card');

        $this->get("/certificate/{$old}")->assertStatus(301)->assertRedirect('/certificate/2026082209');
        $this->get("/verify?code={$old}")->assertRedirect('/certificate/2026082209');
    }

    public function test_a_code_used_by_both_modules_lets_the_visitor_choose(): void
    {
        $c = $this->certificate();
        // Video codes cannot be 10 digits, so force a clash directly to prove the page never guesses.
        $item = $this->video();
        VideographyItem::whereKey($item->id)->update(['video_code' => $c->code]);

        $this->get("/verify?code={$c->code}")->assertOk()
            ->assertSee('More than one record uses')
            ->assertSee(route('records.certificate', $c->code))
            ->assertSee(route('records.video', $c->code));
    }

    public function test_report_and_video_files_are_served_only_through_published_records(): void
    {
        $report = $this->upload($this->pdf(), 'report.pdf');
        $this->assertFalse($report->is_public, 'report files stay private in the media library');
        $c = $this->certificate(['report_media_id' => $report->id]);

        $this->get("/certificate/{$c->code}")->assertSee(route('records.certificate.report', $c->code));
        $this->get("/certificate/{$c->code}/report")->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertHeader('X-Robots-Tag', 'noindex');
        $this->get("/media/{$report->uuid}/original")->assertNotFound();

        app(CertificateManager::class)->update($this->admin, $c, ['report_public' => false]);
        $this->get("/certificate/{$c->code}")->assertDontSee(route('records.certificate.report', $c->code));
        $this->get("/certificate/{$c->code}/report")->assertNotFound();

        $item = $this->video();
        $this->get("/video/{$item->video_code}/file")->assertOk()->assertHeader('Content-Type', 'video/mp4');
        app(VideographyManager::class)->unpublish($this->admin, $item);
        $this->get("/video/{$item->video_code}/file")->assertNotFound();
    }

    public function test_video_page_shows_disclaimer_and_links_a_published_certificate(): void
    {
        $c = $this->certificate();
        $item = $this->video(['details' => ['certification_id' => $c->code], 'terms' => 'Colours may vary on screen.']);

        $this->get("/video/{$item->video_code}")->assertOk()
            ->assertSee('Colours may vary on screen.')
            ->assertSee(route('records.certificate', $c->code));
    }

    public function test_pages_are_hidden_in_production_until_search_is_enabled(): void
    {
        $c = $this->certificate();
        config(['cil.search_enabled' => false]);
        $this->app->detectEnvironment(fn () => 'production');

        $this->get("/certificate/{$c->code}")->assertNotFound()->assertDontSee('Certificate 2026');
        $this->get('/verify')->assertNotFound();

        config(['cil.search_enabled' => true]);
        $this->get("/certificate/{$c->code}")->assertOk();
    }

    public function test_legacy_qr_links_redirect_to_the_new_pages(): void
    {
        $c = $this->certificate();
        $item = $this->video(code: 'RING-77');
        config(['cil.records.legacy_links' => [
            ['pattern' => '#^/verification/?\?(?:.*&)?id=(?<code>[0-9]{10})(?:&|$)#', 'type' => 'certificate'],
            ['pattern' => '#^/product-video/(?<code>[A-Za-z0-9\-]+)/?$#', 'type' => 'video'],
        ]]);

        $this->get("/verification/?id={$c->code}")->assertStatus(301)->assertRedirect("/certificate/{$c->code}");
        $this->get('/product-video/ring-77/')->assertStatus(301)->assertRedirect('/video/RING-77');
        $this->get('/verification/?id=1999010101')->assertRedirect('/verify?code=1999010101');
        $this->get('/verify?code=RING-77')->assertRedirect('/video/RING-77'); // non-matching URLs are untouched
    }

    public function test_search_is_rate_limited(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->get('/verify?code=1999010101')->assertOk();
        }
        $this->get('/verify?code=1999010101')->assertStatus(429);
    }
}
