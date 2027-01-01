<?php

namespace Tests\Feature\Videography;

use App\Enums\StaffRole;
use App\Enums\VideographyStatus;
use App\Filament\Resources\VideographyItems\Pages\CreateVideographyItem;
use App\Filament\Resources\VideographyItems\Pages\ImportVideography;
use App\Filament\Resources\VideographyItems\Pages\ListVideographyItems;
use App\Models\Videography\VideographyItem;
use App\Support\Videography\VideographyImporter;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

class VideographyImportTest extends VideographyTestCase
{
    private string $header = "video_code,video_id,code_date,status,video_file,hide_fields,article,certification_id,metal,firm_name,gross_weight\n";

    public function test_template_and_guide(): void
    {
        $importer = app(VideographyImporter::class);
        $lines = array_map('str_getcsv', explode("\n", trim(substr($importer->templateCsv(), 3))));

        $this->assertSame($importer->templateHeaders(), $lines[0]);
        foreach (['video_code', 'video_id', 'video_file', 'poster_file', 'hide_fields', 'certification_id', 'fluorescence'] as $column) {
            $this->assertContains($column, $lines[0]);
        }
        $this->assertCount(2, $lines);
        $this->assertCount(count($importer->templateHeaders()), $importer->guide());

        $this->actingAs($this->staff(StaffRole::VideographyManager))->get(route('admin.videography.template'))->assertOk()->assertDownload('videography-import-template.csv');
        $this->actingAs($this->staff(StaffRole::CertificateManager))->get(route('admin.videography.template'))->assertForbidden();
    }

    public function test_import_creates_publishes_and_maps_files(): void
    {
        $video = $this->uploadVideo('VID-1.mp4');
        $csv = $this->header
            ."V2026082201,VID-1,2026-08-22,published,VID-1.mp4,firm_name,Ring,2022072501,Gold,Chauhan Sons Jewellers,4.300\n"
            ."RING-9,VID-2,,draft,,,Pendant,,,,\n";

        $preview = $this->checkCsv($csv);
        $this->assertSame(2, $preview->created_count);
        $this->assertSame(0, VideographyItem::count());

        $run = app(VideographyImporter::class)->import($preview)->fresh();
        $this->assertSame(2, $run->created_count);

        $first = VideographyItem::where('video_id', 'VID-1')->firstOrFail();
        $this->assertSame('V2026082201', $first->video_code);
        $this->assertSame(VideographyStatus::Published, $first->status);
        $this->assertSame($video->id, $first->video_media_id);
        $this->assertSame(['firm_name'], $first->hidden_fields);
        $this->assertNotContains('Firm Name', array_column($first->publicDetails(), 'label'));

        $this->assertSame('RING-9', VideographyItem::where('video_id', 'VID-2')->value('video_code'));
    }

    public function test_reimport_is_idempotent_and_update_mode_merges(): void
    {
        $csv = $this->header."V2026010101,VID-5,2026-01-01,,,,Ring,,Gold,,\n";
        $this->importCsv($csv);
        $again = $this->importCsv($csv);

        $this->assertSame(1, VideographyItem::count());
        $this->assertSame(1, $again->skipped_count);

        $update = $this->importCsv($this->header.",VID-5,,,,,,,Platinum,,\n", 'update');
        $this->assertSame(1, $update->updated_count);
        $item = VideographyItem::first();
        $this->assertSame('Platinum', $item->detail('metal'));
        $this->assertSame('Ring', $item->detail('article'));
    }

    public function test_row_errors(): void
    {
        $csv = $this->header
            ."2026082219,,,,,,Ring,,,,\n"          // any format ID: accepted
            .",,,,,,Ring,,,,\n"                     // no code or id
            ."V2026010201,VID-E1,,,,colour,Ring,,,,\n"         // unknown hide field
            ."V2026010202,VID-E2,,published,,,Ring,,,,\n"      // publish without video
            ."V2026010203,VID-E3,,,missing.mp4,,Ring,,,,\n"    // unknown file
            ."V2026010204,VID-E4,,,,,Ring,,,,heavy\n"          // not a number
            ."V2026010205,VID-OK,,,,,Ring,,,,\n"
            ."V2026010205,VID-OK,,,,,Ring,,,,\n";              // duplicate in file

        $run = $this->importCsv($csv);

        $this->assertSame(2, $run->created_count);
        $this->assertSame(6, $run->failed_count);
        $messages = collect($run->row_results)->pluck('messages')->flatten()->implode(' | ');
        foreach (['video_code or a video_id', 'unknown field(s) colour', 'video file is needed to publish', 'missing.mp4', 'must be a number', 'same video_id appears on row 8'] as $expected) {
            $this->assertStringContainsString($expected, $messages);
        }

        $errors = $this->actingAs($this->admin)->get(route('admin.imports.errors', $run))->assertOk()->getContent();
        $this->assertCount(7, array_filter(explode("\n", trim($errors))), 'header + 6 failed rows');
    }

    public function test_admin_create_import_page_and_bulk_upload(): void
    {
        $this->actingAs($this->staff(StaffRole::VideographyManager));
        $video = $this->uploadVideo('V2026120101.mp4');

        Livewire::test(CreateVideographyItem::class)
            ->fillForm(['video_id' => 'VID-X', 'video_media_id' => $video->id,
                'details' => ['article' => 'Bangle', 'gross_weight' => '12.5'], 'hidden_fields' => ['gross_weight']])
            ->call('create')
            ->assertHasNoFormErrors();
        $this->assertSame('V2026120101', VideographyItem::where('video_id', 'VID-X')->value('video_code'));

        // Any format manual code is accepted as the ID.
        Livewire::test(CreateVideographyItem::class)
            ->fillForm(['manual_code' => '2026120101'])
            ->call('create')
            ->assertHasNoFormErrors();
        $this->assertTrue(VideographyItem::where('video_code', '2026120101')->exists());

        Livewire::test(ImportVideography::class)
            ->set('data.file', [UploadedFile::fake()->createWithContent('v.csv', "video_code,video_id,article\nV2026111101,VID-Y,Ring\n")])
            ->set('data.mode', 'create')
            ->call('check')
            ->assertSee('Import 1 row(s)')
            ->call('import');
        $this->assertTrue(VideographyItem::where('video_id', 'VID-Y')->exists());

        Livewire::test(ListVideographyItems::class)
            ->callAction('uploadVideos', data: ['files' => [UploadedFile::fake()->image('VID-Z-poster.jpg', 640, 360)]])
            ->assertHasNoActionErrors();
        $media = \App\Models\Media\MediaFile::where('original_filename', 'VID-Z-poster.jpg')->firstOrFail();
        $this->assertFalse($media->is_public);
        $this->assertSame(config('videography.media_folder'), $media->folder->name);
        $this->assertSame('VID-Z-poster.jpg', $media->title, 'bulk upload never renames the file');
    }

    public function test_certificate_import_page_still_works_after_refactor(): void
    {
        $this->seed(\Database\Seeders\CertificateFieldsSeeder::class);
        app(\App\Support\SiteSettings::class)->save(['certificate_details_enabled' => '1']);
        $this->actingAs($this->staff(StaffRole::CertificateManager));

        Livewire::test(\App\Filament\Resources\Certificates\Pages\ImportCertificates::class)
            ->set('data.file', [UploadedFile::fake()->createWithContent('c.csv', "code,reference,issue_date,article\n2026111101,JOB-R,2026-11-11,Ring\n")])
            ->set('data.mode', 'create')
            ->call('check')
            ->assertSee('Import 1 row(s)')
            ->call('import');

        $this->assertSame('2026111101', \App\Models\Certificates\Certificate::value('code'));
    }
}
