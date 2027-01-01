<?php

namespace Tests\Feature\Records;

use App\Actions\Certificates\CertificateManager;
use App\Actions\Videography\VideographyManager;
use App\Models\Certificates\Certificate;
use App\Models\Videography\VideographyItem;
use App\Support\SiteSettings;
use Carbon\CarbonImmutable;
use Database\Seeders\CertificateFieldsSeeder;
use Database\Seeders\VideographyFieldsSeeder;
use Tests\Feature\Videography\VideographyTestCase;

class PublicRecordsTest extends VideographyTestCase
{
    private int $refs = 0;

    private int $videoRefs = 0;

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
        ], null, CarbonImmutable::parse($date)->format('Ymd').str_pad((string) $this->refs, 2, '0', STR_PAD_LEFT));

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
        ], null, $code ?? 'V20260822'.str_pad((string) ++$this->videoRefs, 2, '0', STR_PAD_LEFT));

        return $publish ? $manager->publish($this->admin, $item) : $item;
    }

    public function test_search_opens_the_certificate_page_and_tolerates_spacing(): void
    {
        $c = $this->certificate();

        // Canonical address is the printed-QR format /?s=CODE; /verify and the
        // old /certificate/{code} address both redirect to it.
        $this->get('/verify?code='.urlencode(' 2026 0822 01 '))->assertRedirect('/?s='.$c->code);
        $this->get('/verify?code=2026-08-22-01')->assertRedirect('/?s='.$c->code);
        $this->get("/certificate/{$c->code}")->assertStatus(301)->assertRedirect('/?s='.$c->code);

        $this->get('/?s='.$c->code)->assertOk()
            ->assertSee('2026082201')
            // No details table: certificate left, Terms right, nothing else.
            ->assertDontSee('22 August 2026')->assertDontSee('Ring')
            ->assertDontSee('Secret Jewellers')->assertDontSee('JOB-991')->assertDontSee('staff only note')
            ->assertSee('noindex', false);
    }

    public function test_search_opens_the_video_page_with_only_public_fields(): void
    {
        $item = $this->video(['video_id' => '0', 'hidden_fields' => ['firm_name']]);

        $this->get('/verify?code='.strtolower($item->video_code))->assertRedirect('/?s='.$item->video_code);
        $this->get('/?s='.$item->video_code)->assertOk()
            ->assertSee('Pendant')->assertSee('Video ID')->assertSee(route('records.video.file', $item->video_code))
            ->assertDontSee('Chauhan Sons')->assertDontSee('staff only note');
        $this->get('/video/'.strtolower($item->video_code))->assertStatus(301)->assertRedirect('/?s='.$item->video_code);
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
            $this->get('/verify?code='.urlencode($code))->assertOk()->assertSee('No data found. Please check your certificate / report / video code.')->assertDontSee('<script>', false);
        }

        // Old-style addresses redirect to the canonical search URL, which then
        // shows the same no-match page as an unknown code (no draft leak).
        $this->get("/certificate/{$draft->code}")->assertStatus(301)->assertRedirect('/?s='.$draft->code);
        $this->get('/?s='.$draft->code)->assertOk()->assertSee('No data found. Please check your certificate / report / video code.');
        $this->get("/video/{$draftVideo->video_code}")->assertStatus(301)->assertRedirect('/?s='.$draftVideo->video_code);
        $this->get('/?s='.$draftVideo->video_code)->assertOk()->assertSee('No data found. Please check your certificate / report / video code.');
        $this->get("/certificate/{$draft->code}/report")->assertNotFound();
        $this->get("/video/{$draftVideo->video_code}/file")->assertNotFound();
    }

    public function test_an_old_certificate_code_redirects_to_the_current_one(): void
    {
        $c = $this->certificate();
        $old = $c->code;
        app(CertificateManager::class)->changeCode($this->admin, $c, '2026082209', 'Typo on the card');

        $this->get("/certificate/{$old}")->assertStatus(301)->assertRedirect('/?s=2026082209');
        $this->get("/verify?code={$old}")->assertRedirect('/?s=2026082209');
    }

    public function test_a_code_used_by_both_modules_lets_the_visitor_choose(): void
    {
        $c = $this->certificate();
        // Video codes cannot be 10 digits, so force a clash directly to prove the page never guesses.
        $item = $this->video();
        VideographyItem::whereKey($item->id)->update(['video_code' => $c->code]);

        $this->get("/verify?code={$c->code}")->assertOk()
            ->assertSee('More than one record uses')
            ->assertSee('?s='.$c->code.'&type=certificate', false)
            ->assertSee('?s='.$c->code.'&type=video', false);

        // Each choice link opens that record at the canonical /?s=CODE address.
        $this->get('/?s='.$c->code.'&type=certificate')->assertOk()->assertSee($c->code);
        $this->get('/?s='.$c->code.'&type=video')->assertOk()->assertSee('Pendant');
    }

    public function test_report_and_video_files_are_served_only_through_published_records(): void
    {
        $report = $this->upload($this->pdf(), 'report.pdf');
        $this->assertFalse($report->is_public, 'report files stay private in the media library');
        $c = $this->certificate(['report_media_id' => $report->id]);

        $this->get('/?s='.$c->code)->assertSee(route('records.certificate.report', $c->code));
        $this->get("/certificate/{$c->code}/report")->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertHeader('X-Robots-Tag', 'noindex');
        $this->get("/media/{$report->uuid}/original")->assertNotFound();

        app(CertificateManager::class)->update($this->admin, $c, ['report_public' => false]);
        $this->get('/?s='.$c->code)->assertDontSee(route('records.certificate.report', $c->code));
        $this->get("/certificate/{$c->code}/report")->assertNotFound();

        $item = $this->video();
        $this->get("/video/{$item->video_code}/file")->assertOk()->assertHeader('Content-Type', 'video/mp4');
        app(VideographyManager::class)->unpublish($this->admin, $item);
        $this->get("/video/{$item->video_code}/file")->assertNotFound();
    }

    public function test_certificate_page_embeds_the_pdf_report_and_shows_terms_beside_it(): void
    {
        $report = $this->upload($this->pdf(), 'report.pdf');
        $c = $this->certificate(['report_media_id' => $report->id]);

        // No approved wording anywhere yet: neutral placeholder, no invented terms.
        $this->get('/?s='.$c->code)->assertOk()
            ->assertSee('<iframe', false)
            ->assertSee('loading="lazy"', false)
            ->assertSee(route('records.certificate.report', $c->code))
            ->assertDontSee('Open the full report (PDF)')
            ->assertDontSee('Open the full certificate')
            ->assertDontSee('Download report')
            ->assertSee('Terms &amp; Conditions', false)
            ->assertSee('will be published here once they are approved by CIL India');

        // Site-wide default appears once staff set it.
        app(SiteSettings::class)->save(['certificate_terms' => 'Approved default certificate terms.']);
        $this->get('/?s='.$c->code)->assertOk()
            ->assertSee('Approved default certificate terms.')
            ->assertDontSee('will be published here once they are approved');

        // A per-certificate override wins over the site default.
        app(CertificateManager::class)->update($this->admin, $c, ['terms' => 'Terms for this certificate only.']);
        $this->get('/?s='.$c->code)->assertOk()
            ->assertSee('Terms for this certificate only.')
            ->assertDontSee('Approved default certificate terms.');
    }

    public function test_certificate_page_shows_a_photo_report_large_with_responsive_copies(): void
    {
        $photo = $this->upload($this->png(1600, 1200), 'certificate.png');
        $c = $this->certificate(['report_media_id' => $photo->id]);

        $this->get('/?s='.$c->code)->assertOk()
            ->assertSee('srcset=', false)
            ->assertSee(route('records.certificate.report', [$c->code, 'variant' => 'w1024']), false)
            ->assertSee('draggable="false"', false)
            ->assertDontSee('Open the full certificate')
            ->assertDontSee('Open the full report (PDF)')
            ->assertDontSee('Download report');

        // Responsive copies are served through the same public record route.
        $this->get("/certificate/{$c->code}/report?variant=w640")->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex');
        $this->get("/certificate/{$c->code}/report?variant=poster")->assertNotFound();
    }

    public function test_certificate_page_without_a_public_file_shows_a_clear_empty_state(): void
    {
        $c = $this->certificate();

        $this->get('/?s='.$c->code)->assertOk()
            ->assertSee('Certificate file not shown online')
            ->assertSee('Terms &amp; Conditions', false);
    }

    public function test_video_page_autoplays_muted_on_a_loop_with_controls(): void
    {
        $item = $this->video();

        $this->get('/?s='.$item->video_code)->assertOk()
            ->assertSee('controls controlslist="nodownload"', false)
            ->assertSee('autoplay muted loop playsinline', false)
            ->assertSee('preload="auto"', false)
            ->assertDontSee('Download');
    }

    public function test_verify_form_shows_a_visible_label(): void
    {
        $this->get('/verify')->assertOk()
            ->assertSee('>Certificate or video code</label>', false)
            ->assertDontSee('class="sr-only">Certificate or video code', false);
    }

    public function test_video_page_shows_disclaimer_and_links_a_published_certificate(): void
    {
        $c = $this->certificate();
        $item = $this->video(['details' => ['certification_id' => $c->code], 'terms' => 'Colours may vary on screen.']);

        $this->get('/?s='.$item->video_code)->assertOk()
            ->assertSee('Colours may vary on screen.')
            // Certification ID links through the printed QR search format.
            ->assertSee('href="/?s='.$c->code.'"', false)
            ->assertSee('CIL INDIA');
    }

    public function test_v6_seeder_puts_the_old_site_terms_on_certificate_and_video_pages(): void
    {
        // Staging demo records carrying their own demo terms.
        $demo = $this->certificate(['terms' => 'Demo certificate terms.'], date: '2026-12-25');
        $demoPdf = $this->certificate(['terms' => 'Demo PDF terms.'], date: '2026-12-25');
        $demoVideo = $this->video(['terms' => 'Demo video terms.']);
        VideographyItem::whereKey($demoVideo->id)->update(['video_code' => 'V2026122501']);
        $this->assertSame('2026122501', $demo->code);
        $this->assertSame('2026122502', $demoPdf->code);

        $this->seed(\Database\Seeders\SiteContentV6Seeder::class);
        $this->seed(\Database\Seeders\SiteContentV6Seeder::class); // safe to re-run

        // Demo per-record terms are cleared, so the old site's Terms show.
        $this->get('/?s='.$demo->code)->assertOk()
            ->assertSee('The Identification Certificate and report is issued by CIL')
            ->assertSee('Subject to Chandigarh Jurisdiction.')
            ->assertSee('CIL will not be responsible for Purity of Gold')
            ->assertDontSee('Demo certificate terms.')
            // Exactly as the old site had it, original spelling included.
            ->assertSee('equipments vailable')
            ->assertSee('detected and dislose')
            ->assertSee('guaranty/warranty')
            ->assertSee('laboratory andhas no');

        $this->get('/?s=V2026122501')->assertOk()
            ->assertSee('Terms &amp; Conditions', false)
            ->assertSee('amount it receives as a fee in connection with Videography')
            ->assertSee('Subject to Chandigarh Jurisdiction.')
            ->assertDontSee('Demo video terms.')
            // Product Details exactly as the old site: every field, in order.
            ->assertSeeInOrder(['Video ID', 'Article', 'Certification ID', 'Certification Lab', 'Metal', 'Firm Name', 'Gross Weight', 'Carat Weight', 'Karat', 'Color', 'Clarity', 'Cut', 'Shape', 'Polish', 'Symmetry', 'Fluorescence'])
            // No report for this article: Certification ID is a dash.
            ->assertSee('Certification ID</th>', false);
    }

    public function test_pages_are_hidden_in_production_until_search_is_enabled(): void
    {
        $c = $this->certificate();
        config(['cil.search_enabled' => false]);
        $this->app->detectEnvironment(fn () => 'production');

        $this->get("/certificate/{$c->code}")->assertNotFound()->assertDontSee('Certificate 2026');
        $this->get('/verify')->assertNotFound();

        config(['cil.search_enabled' => true]);
        $this->get("/certificate/{$c->code}")->assertStatus(301)->assertRedirect('/?s='.$c->code);
        $this->get('/?s='.$c->code)->assertOk();
    }

    public function test_legacy_qr_links_redirect_to_the_new_pages(): void
    {
        $c = $this->certificate();
        $item = $this->video(code: 'RING-77');
        config(['cil.records.legacy_links' => [
            ['pattern' => '#^/verification/?\?(?:.*&)?id=(?<code>[0-9]{10})(?:&|$)#', 'type' => 'certificate'],
            ['pattern' => '#^/product-video/(?<code>[A-Za-z0-9\-]+)/?$#', 'type' => 'video'],
        ]]);

        $this->get("/verification/?id={$c->code}")->assertStatus(301)->assertRedirect('/?s='.$c->code);
        $this->get('/product-video/ring-77/')->assertStatus(301)->assertRedirect('/?s=RING-77');
        $this->get('/verification/?id=1999010101')->assertRedirect('/?s=1999010101');
        $this->get('/verify?code=RING-77')->assertRedirect('/?s=RING-77'); // non-matching URLs are untouched
    }

    public function test_homepage_s_query_is_the_printed_qr_search_format(): void
    {
        $this->seed(\Database\Seeders\SitePagesSeeder::class);
        $c = $this->certificate();
        $item = $this->video();

        // /?s=CODE is canonical and renders in place (printed QR codes never
        // redirect): no V means certificate/report, V means video.
        $this->get('/?s='.$c->code)->assertOk()->assertSee($c->code);
        $this->get('/?s='.strtolower($item->video_code))->assertOk()->assertSee('Pendant');
        $this->get('/?s='.urlencode(' 2026-08-22-01 '))->assertOk()->assertSee($c->code);

        // Unknown code: themed no-data section with the search again below
        // the heading (the top search stays too), never a 500.
        $response = $this->get('/?s=1999010101')->assertOk()
            ->assertSee('No data found. Please check your certificate / report / video code.')
            ->assertSee('id="verify-code"', false)
            ->assertSee('id="verify-code-again"', false)
            ->assertDontSee('No matching public record found');
        $this->assertSame(2, substr_count($response->getContent(), 'name="s"'), 'search box at the top and again under the heading');
        $this->get('/?s='.urlencode('<script>'))->assertOk()->assertSee('No data found. Please check your certificate / report / video code.')
            ->assertDontSee('<script>', false);

        // Empty s is just the homepage; old /verify?code= links keep working.
        $this->get('/?s=')->assertOk();
        $this->get('/verify?code='.$c->code)->assertRedirect('/?s='.$c->code);
        $this->get('/verify?s='.$item->video_code)->assertRedirect('/?s='.$item->video_code);
    }

    public function test_search_is_rate_limited(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->get('/verify?code=1999010101')->assertOk();
        }
        $this->get('/verify?code=1999010101')->assertStatus(429);
    }
}
