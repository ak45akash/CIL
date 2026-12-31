<?php

namespace Tests\Feature\Media;

use App\Enums\MediaKind;
use App\Enums\MediaProcessingStatus;
use App\Exceptions\DuplicateMediaException;
use App\Exceptions\MediaRejectedException;
use Illuminate\Support\Facades\Storage;

class MediaStorageTest extends MediaTestCase
{
    public function test_original_is_stored_byte_for_byte_with_checksum(): void
    {
        $source = $this->png(1800, 1200);
        $media = $this->upload($source, 'Gold_Ring-front.png');

        $this->assertSame(MediaKind::Image, $media->kind);
        $this->assertSame('image/png', $media->mime_type);
        $this->assertSame(hash_file('sha256', $source), $media->sha256);
        $this->assertSame(file_get_contents($source), Storage::disk('media')->get($media->path));
        $this->assertSame([1800, 1200], [$media->width, $media->height]);
        $this->assertSame('Gold_Ring-front.png', $media->title, 'the uploaded name is never renamed');
        $this->assertSame('Gold_Ring-front.png', $media->original_filename);
        $this->assertTrue($media->is_public, 'images are public by default');
        $this->assertStringNotContainsString($media->path, $media->toJson(), 'storage path must never be serialised');
    }

    public function test_uploads_are_sorted_into_year_and_month_folders(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 25));

        $media = $this->upload($this->png(700, 500));

        $this->assertSame("originals/2026/12/{$media->uuid}.png", $media->path);
        Storage::disk('media')->assertExists($media->path);

        $derivative = $media->derivative('w640');
        $this->assertSame("derivatives/2026/12/{$media->uuid}/w640.webp", $derivative->path);
        Storage::disk('media')->assertExists($derivative->path);
    }

    public function test_media_stored_at_an_old_path_still_serves(): void
    {
        $media = $this->upload($this->png(700, 500));

        // Simulate a pre-existing file from the old layout: move the bytes and
        // point the record at the old-style path, as staging records already do.
        $oldPath = 'originals/2025/ab/'.$media->uuid.'.png';
        Storage::disk('media')->move($media->path, $oldPath);
        $media->forceFill(['path' => $oldPath])->save();

        $this->get($media->fresh()->publicUrl())->assertOk()->assertHeader('Content-Type', 'image/png');
    }

    public function test_responsive_webp_derivatives_up_to_full_width_without_upscaling(): void
    {
        $media = $this->upload($this->png(1800, 1200));

        $this->assertSame(MediaProcessingStatus::Ready, $media->processing_status);
        $this->assertSame(['w320', 'w640', 'w1024', 'w1600', 'w1800'], $media->responsiveDerivatives()->pluck('variant')->all());

        $w640 = $media->derivative('w640');
        $this->assertSame('image/webp', $w640->mime_type);
        $this->assertSame([640, 427], [$w640->width, $w640->height]);
        $this->assertSame([640, 427], array_slice(getimagesizefromstring(Storage::disk('media')->get($w640->path)), 0, 2));
    }

    public function test_small_images_get_a_single_copy_at_their_own_size(): void
    {
        $media = $this->upload($this->png(200, 100));

        $this->assertSame(['w200'], $media->responsiveDerivatives()->pluck('variant')->all());
    }

    public function test_pdfs_are_never_modified_or_processed(): void
    {
        $source = $this->pdf();
        $media = $this->upload($source, 'Sample Report.pdf');

        $this->assertSame(MediaKind::Pdf, $media->kind);
        $this->assertFalse($media->is_public, 'PDFs are private by default');
        $this->assertSame(MediaProcessingStatus::NotRequired, $media->processing_status);
        $this->assertCount(0, $media->derivatives);
        $this->assertSame(file_get_contents($source), Storage::disk('media')->get($media->path));
    }

    public function test_file_type_is_detected_from_contents_not_the_name(): void
    {
        $this->expectException(MediaRejectedException::class);
        $this->upload($this->temp('<?php echo "hi";', '.jpg'), 'innocent.jpg');
    }

    public function test_svg_is_refused(): void
    {
        $this->expectException(MediaRejectedException::class);
        $this->upload($this->temp('<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>', '.svg'), 'logo.svg');
    }

    public function test_size_limit_is_enforced(): void
    {
        config(['media.kinds.image.max_mb' => 0]);

        $this->expectException(MediaRejectedException::class);
        $this->upload($this->png(50, 50));
    }

    public function test_identical_files_are_detected_and_can_be_allowed_deliberately(): void
    {
        $source = $this->png(300, 300);
        $first = $this->upload($source);

        try {
            $this->upload($source, 'copy.png');
            $this->fail('Expected DuplicateMediaException');
        } catch (DuplicateMediaException $e) {
            $this->assertTrue($e->existing->is($first));
        }

        $second = $this->upload($source, 'copy.png', allowDuplicate: true);
        $this->assertNotSame($first->uuid, $second->uuid);
    }

    public function test_video_metadata_and_poster_when_ffmpeg_is_available(): void
    {
        $inspector = app(\App\Support\Media\MediaInspector::class);
        if (! $inspector->ffmpegAvailable() || ! $inspector->ffprobeAvailable()) {
            $this->markTestSkipped('FFmpeg is not installed on this machine.');
        }

        $video = tempnam(sys_get_temp_dir(), 'cil-test-').'.mp4';
        (new \Symfony\Component\Process\Process([
            $inspector->binary('ffmpeg'), '-v', 'error', '-y', '-f', 'lavfi', '-i', 'color=c=black:s=320x240:d=2',
            '-c:v', 'libx264', '-pix_fmt', 'yuv420p', $video,
        ]))->mustRun();

        $media = $this->upload($video, 'ring.mp4');
        @unlink($video);

        $this->assertSame(MediaKind::Video, $media->kind);
        $this->assertSame([320, 240], [$media->width, $media->height]);
        $this->assertEqualsWithDelta(2.0, $media->duration_seconds, 0.2);
        $this->assertNotNull($media->derivative('poster'), (string) $media->processing_error);
        $this->assertSame(MediaProcessingStatus::Ready, $media->processing_status);
    }
}
