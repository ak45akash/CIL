<?php

namespace Tests\Feature\Media;

use App\Actions\Media\ReplaceMediaFile;
use App\Actions\Media\TrashMediaFile;
use App\Enums\StaffRole;
use App\Exceptions\MediaInUseException;
use App\Exceptions\MediaRejectedException;
use App\Models\Media\MediaFile;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Storage;
use Tests\Fixtures\TestArticle;

class MediaLifecycleTest extends MediaTestCase
{
    public function test_usage_is_tracked_when_content_references_media(): void
    {
        $a = $this->upload($this->png(400, 300));
        $b = $this->upload($this->png(400, 301));

        $article = TestArticle::create(['title' => 'Ring care', 'featured_media_id' => $a->id, 'gallery' => [$b->id], 'published' => true]);

        $this->assertTrue($a->isInUse());
        $report = $a->usageReport();
        $this->assertSame('Article: Ring care', $report[0]['label']);
        $this->assertTrue($report[0]['published']);

        $article->update(['featured_media_id' => null, 'gallery' => []]);
        $this->assertFalse($a->fresh()->isInUse());
        $this->assertFalse($b->fresh()->isInUse());
    }

    public function test_usage_survives_repeated_saves(): void
    {
        $media = $this->upload($this->png(400, 300));
        $article = TestArticle::create(['title' => 'Saved often', 'featured_media_id' => $media->id]);

        $article->update(['title' => 'Edited once']);
        $article->fresh()->update(['title' => 'Edited twice']);
        $article->fresh()->touch();

        $this->assertSame(1, $media->usages()->count(), 'regression: Eloquent Collection::except() filters by primary key and deleted usages on re-save');
    }

    public function test_media_in_use_cannot_be_trashed(): void
    {
        $media = $this->upload($this->png(400, 300));
        TestArticle::create(['title' => 'Draft', 'featured_media_id' => $media->id]);

        $this->expectException(MediaInUseException::class);
        app(TrashMediaFile::class)->trash($this->admin, $media);
    }

    public function test_trash_restore_and_purge(): void
    {
        $media = $this->upload($this->png(700, 500));
        $paths = [$media->path, ...$media->derivatives->pluck('path')];
        $actions = app(TrashMediaFile::class);

        $actions->trash($this->admin, $media);
        $this->assertSoftDeleted($media);
        Storage::disk('media')->assertExists($paths);

        $actions->restore($this->admin, $media);
        $this->assertNotSoftDeleted($media);

        try {
            $actions->purge($this->admin, $media->fresh());
            $this->fail('Purge must require the trash first');
        } catch (MediaInUseException) {
        }

        $actions->trash($this->admin, $media->fresh());
        $actions->purge($this->admin, MediaFile::withTrashed()->find($media->id));

        $this->assertDatabaseMissing('media_files', ['id' => $media->id]);
        $this->assertDatabaseCount('media_derivatives', 0);
        Storage::disk('media')->assertMissing($paths);
        $this->assertDatabaseHas('activity_log', ['event' => 'purged']);
    }

    public function test_replacing_keeps_id_usages_and_the_previous_original(): void
    {
        $oldSource = $this->png(800, 600, [10, 10, 10]);
        $media = $this->upload($oldSource, 'old.png');
        TestArticle::create(['title' => 'Live', 'featured_media_id' => $media->id, 'published' => true]);
        $oldSha = $media->sha256;

        $newSource = $this->png(1200, 900, [200, 200, 200]);
        $replaced = app(ReplaceMediaFile::class)->handle($this->admin, $media, $newSource, 'new.png');

        $this->assertSame($media->uuid, $replaced->uuid);
        $this->assertSame(hash_file('sha256', $newSource), $replaced->sha256);
        $this->assertSame([1200, 900], [$replaced->width, $replaced->height]);
        $this->assertTrue($replaced->isInUse());

        $version = $replaced->versions()->first();
        $this->assertSame($oldSha, $version->sha256);
        $this->assertSame(file_get_contents($oldSource), Storage::disk('media')->get($version->path));
        Storage::disk('media')->assertExists($replaced->path);

        $log = \Spatie\Activitylog\Models\Activity::where('event', 'replaced')->first();
        $this->assertSame(1, $log->properties['used_in_published']);
    }

    public function test_replacement_must_be_same_kind_and_a_different_file(): void
    {
        $source = $this->png(400, 300);
        $media = $this->upload($source);

        foreach ([[$this->pdf(), 'report.pdf'], [$source, 'same.png']] as [$path, $name]) {
            try {
                app(ReplaceMediaFile::class)->handle($this->admin, $media, $path, $name);
                $this->fail("Expected rejection for {$name}");
            } catch (MediaRejectedException) {
                $this->assertSame($source === $path ? $media->sha256 : $media->sha256, $media->fresh()->sha256);
            }
        }
    }

    public function test_permissions_are_enforced_by_the_actions(): void
    {
        $editor = $this->staff(StaffRole::BlogEditor);
        $auditor = $this->staff(StaffRole::Auditor);

        $media = $this->upload($this->png(300, 200), as: $editor);
        $this->assertSame($editor->id, $media->uploaded_by);

        try {
            app(TrashMediaFile::class)->trash($editor, $media);
            $this->fail('Blog editors cannot delete media');
        } catch (AuthorizationException) {
        }

        $this->expectException(AuthorizationException::class);
        $this->upload($this->png(300, 201), as: $auditor);
    }
}
