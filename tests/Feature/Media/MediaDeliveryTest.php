<?php

namespace Tests\Feature\Media;

use App\Enums\StaffRole;
use App\Filament\Resources\MediaFiles\Pages\ListMediaFiles;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

class MediaDeliveryTest extends MediaTestCase
{
    public function test_public_files_are_served_with_safe_headers(): void
    {
        $media = $this->upload($this->png(700, 500));

        $original = $this->get($media->publicUrl())->assertOk();
        $original->assertHeader('Content-Type', 'image/png');
        $original->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('sandbox', $original->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString('immutable', $original->headers->get('Cache-Control'));

        $this->get($media->publicUrl('w640'))->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->get(route('media.show', [$media->uuid, 'w9999']))->assertNotFound();
    }

    public function test_private_and_trashed_files_are_not_public(): void
    {
        $pdf = $this->upload($this->pdf());
        $this->get($pdf->publicUrl())->assertNotFound();

        $image = $this->upload($this->png(300, 300));
        $image->delete();
        $this->get(route('media.show', [$image->uuid, 'original']))->assertNotFound();
    }

    public function test_staff_preview_needs_a_signed_link_and_permission(): void
    {
        $pdf = $this->upload($this->pdf());
        $signed = $pdf->previewUrl();

        $this->get($signed)->assertRedirect('/admin/login');
        $this->actingAs($this->staff(StaffRole::Auditor))->get(route('media.preview', [$pdf->uuid, 'original']))->assertForbidden(); // unsigned
        $this->actingAs($this->staff(StaffRole::Auditor))->get($signed)->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_original_download_requires_media_permission(): void
    {
        $pdf = $this->upload($this->pdf());

        $this->actingAs($this->staff(StaffRole::BlogEditor))->get(route('media.download', $pdf->uuid))
            ->assertOk()
            ->assertDownload($pdf->downloadName());

        $noMedia = $this->staff(StaffRole::Auditor);
        $noMedia->roles()->detach();
        $noMedia->givePermissionTo('blog.view');
        $this->actingAs($noMedia->fresh())->get(route('media.download', $pdf->uuid))->assertForbidden();
    }

    public function test_library_screens_and_upload_action(): void
    {
        $this->upload($this->png(400, 300));
        $manager = $this->staff(StaffRole::MediaManager);
        $this->actingAs($manager);

        $this->get('/admin/media')->assertOk();

        Livewire::test(ListMediaFiles::class)
            ->assertCanSeeTableRecords(\App\Models\Media\MediaFile::all())
            ->call('setViewMode', 'list')
            ->assertSet('viewMode', 'list')
            ->callAction('upload', data: [
                'files' => [UploadedFile::fake()->image('diamond-ring.jpg', 900, 600)],
                'visibility' => 'private',
            ])
            ->assertHasNoActionErrors();

        $uploaded = \App\Models\Media\MediaFile::where('original_filename', 'diamond-ring.jpg')->firstOrFail();
        $this->assertFalse($uploaded->is_public);
        $this->assertSame('diamond-ring.jpg', $uploaded->title, 'the uploaded name is never renamed');

        $this->get("/admin/media/{$uploaded->uuid}/edit")->assertOk()->assertSee($uploaded->sha256);
    }

    public function test_library_filters_apply(): void
    {
        $used = $this->upload($this->png(300, 200));
        $unused = $this->upload($this->png(300, 201));
        \Tests\Fixtures\TestArticle::create(['title' => 'Uses one', 'featured_media_id' => $used->id]);
        $this->actingAs($this->admin);

        Livewire::test(ListMediaFiles::class)
            ->filterTable('in_use', true)
            ->assertCanSeeTableRecords([$unused])
            ->assertCanNotSeeTableRecords([$used])
            ->resetTableFilters()
            ->filterTable('uploaded', ['from' => now()->addDay()->toDateString()])
            ->assertCanNotSeeTableRecords([$used, $unused]);
    }

    public function test_staff_without_media_permission_cannot_open_the_library(): void
    {
        $user = $this->staff(StaffRole::Auditor);
        $user->roles()->detach();
        $user->givePermissionTo('blog.view');

        $this->actingAs($user->fresh())->get('/admin/media')->assertForbidden();
    }
}
