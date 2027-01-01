<?php

namespace Tests\Feature\Videography;

use App\Actions\Certificates\CertificateManager;
use App\Actions\Videography\VideographyManager;
use App\Enums\MediaKind;
use App\Enums\StaffRole;
use App\Enums\VideographyStatus;
use App\Exceptions\VideoCodeException;
use App\Models\Videography\VideographyField;
use App\Support\SiteSettings;
use App\Support\Videography\VideoCode;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class VideographyRecordsTest extends VideographyTestCase
{
    public function test_spec_fields_are_seeded_without_example_values(): void
    {
        $this->assertSame(
            ['Article', 'Certification ID', 'Certification Lab', 'Metal', 'Firm Name', 'Gross Weight', 'Carat Weight', 'Karat', 'Color', 'Clarity', 'Cut', 'Shape', 'Polish', 'Symmetry', 'Fluorescence'],
            VideographyField::activeFields()->pluck('label')->all(),
        );

        $item = app(VideographyManager::class)->create($this->admin, [], null, 'V2026082201');
        $this->assertSame([], $item->publicDetails(), 'screenshot values are examples, not defaults');
    }

    public function test_codes_are_never_generated_the_given_id_is_kept_exactly(): void
    {
        $manager = app(VideographyManager::class);

        // No code given: refused, never auto-generated or renamed.
        try {
            $manager->create($this->admin, [], Carbon::parse('2026-08-22'));
            $this->fail('a code was generated');
        } catch (VideoCodeException $e) {
            $this->assertStringContainsString('never generated or renamed', $e->getMessage());
        }

        // Any format, kept exactly as given — case and spaces included.
        $this->assertSame('v2026082205', $manager->create($this->admin, [], null, 'v2026082205')->video_code);
        $this->assertSame('ring-77', $manager->create($this->admin, [], null, ' ring-77 ')->video_code);
        $this->assertSame('2026082219', $manager->create($this->admin, [], null, '2026082219')->video_code);
        $this->assertSame('A', $manager->create($this->admin, [], null, 'A')->video_code);
        $this->assertSame('bad code!', $manager->create($this->admin, [], null, 'bad code!')->video_code);

        foreach (['ring-77' => 'taken', 'RING-77' => 'taken in another case'] as $code => $why) {
            try {
                $manager->create($this->admin, [], null, $code);
                $this->fail("Accepted {$code} ({$why})");
            } catch (VideoCodeException) {
                $this->assertTrue(true);
            }
        }
    }

    public function test_video_id_and_certification_id_are_separate(): void
    {
        $certificate = app(CertificateManager::class)->create($this->admin, ['details' => ['article' => 'Ring']], null, '2022072501');
        $item = app(VideographyManager::class)->create($this->admin, ['video_id' => '0', 'details' => ['certification_id' => '2022072501']], null, 'V2022072501');

        $this->assertSame('0', $item->video_id);
        $this->assertSame('2022072501', $item->detail('certification_id'));
        $this->assertTrue($item->matchingCertificate()->is($certificate), 'linked for reference only');

        $other = app(VideographyManager::class)->create($this->admin, ['details' => ['certification_id' => '9999999999']], null, 'V2022072502');
        $this->assertNull($other->matchingCertificate(), 'no certificate is required');

        $this->expectException(ValidationException::class);
        app(VideographyManager::class)->create($this->admin, ['video_id' => '0'], null, 'V2022072503');
    }

    public function test_per_video_visibility_and_field_defaults(): void
    {
        VideographyField::where('key', 'certification_lab')->update(['is_public' => false]);

        $item = app(VideographyManager::class)->create($this->admin, [
            'details' => ['article' => 'Ring', 'firm_name' => 'Chauhan Sons Jewellers', 'certification_lab' => 'CIL INDIA', 'gross_weight' => '4.300'],
            'hidden_fields' => ['firm_name', 'not_a_field'],
        ], null, 'V2026082301');

        $public = collect($item->publicDetails());
        $this->assertSame(['Article', 'Gross Weight'], $public->pluck('label')->all());
        $this->assertSame('4.300 g', $public->firstWhere('label', 'Gross Weight')['value']);
        $this->assertSame(['firm_name'], $item->hidden_fields);
        $this->assertSame('Chauhan Sons Jewellers', $item->detail('firm_name'), 'hidden values are kept for staff');
    }

    public function test_disclaimer_defaults_to_site_setting_and_can_be_overridden(): void
    {
        $item = app(VideographyManager::class)->create($this->admin, [], null, 'V2026082302');
        $this->assertNull($item->disclaimer(), 'nothing shown until CIL approves wording');

        app(SiteSettings::class)->save(['videography_disclaimer' => 'Approved default terms.']);
        $this->assertSame('Approved default terms.', $item->fresh()->disclaimer());

        app(VideographyManager::class)->update($this->admin, $item, ['terms' => 'Special terms for this piece.']);
        $this->assertSame('Special terms for this piece.', $item->fresh()->disclaimer());
    }

    public function test_publishing_requires_a_video_and_tracks_media(): void
    {
        $manager = app(VideographyManager::class);
        $item = $manager->create($this->admin, ['details' => ['article' => 'Ring']], null, 'V2026082303');

        try {
            $manager->publish($this->admin, $item);
            $this->fail('published without video');
        } catch (ValidationException) {
        }

        $video = $this->uploadVideo();
        $this->assertSame(MediaKind::Video, $video->kind);
        $poster = $this->upload($this->png(800, 600));

        $manager->update($this->admin, $item, ['video_media_id' => $video->id, 'poster_media_id' => $poster->id]);
        $manager->publish($this->admin, $item->fresh());

        $this->assertSame(VideographyStatus::Published, $item->fresh()->status);
        $this->assertTrue($video->isInUse());
        $this->assertTrue($poster->isInUse());

        $this->expectException(ValidationException::class);
        $manager->update($this->admin, $item->fresh(), ['video_media_id' => $poster->id]); // an image is not a video
    }

    public function test_code_changes_only_before_first_publication(): void
    {
        $manager = app(VideographyManager::class);
        $item = $manager->create($this->admin, ['video_media_id' => $this->uploadVideo()->id], null, 'V2026082304');

        $manager->changeCode($this->admin, $item, 'RING-01');
        $this->assertSame('RING-01', $item->fresh()->video_code);

        $manager->publish($this->admin, $item->fresh());
        $manager->unpublish($this->admin, $item->fresh());

        $this->expectException(AuthorizationException::class);
        $manager->changeCode($this->admin, $item->fresh(), 'RING-02');
    }

    public function test_permissions(): void
    {
        $videographer = $this->staff(StaffRole::VideographyManager);
        $item = app(VideographyManager::class)->create($videographer, ['video_media_id' => $this->uploadVideo()->id], null, 'V2026082305');
        app(VideographyManager::class)->publish($videographer, $item);

        $writer = $this->staff(StaffRole::Auditor);
        $writer->givePermissionTo(['videography.create', 'videography.update']);
        $this->assertFalse($writer->can('update', $item->fresh()), 'live videos need publish rights to edit');
        $this->assertFalse($this->staff(StaffRole::CertificateManager)->can('videography.view'));

        $this->actingAs($this->staff(StaffRole::Auditor))->get('/admin/videography')->assertOk();
        $this->actingAs($this->staff(StaffRole::CertificateManager))->get('/admin/videography')->assertForbidden();

        $this->expectException(AuthorizationException::class);
        app(VideographyManager::class)->create($this->staff(StaffRole::BlogEditor), [], null, 'V2026082306');
    }
}
