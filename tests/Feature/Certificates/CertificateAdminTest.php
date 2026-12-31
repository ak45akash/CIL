<?php

namespace Tests\Feature\Certificates;

use App\Enums\CertificateStatus;
use App\Enums\StaffRole;
use App\Filament\Resources\Certificates\Pages\CreateCertificate;
use App\Filament\Resources\Certificates\Pages\EditCertificate;
use App\Filament\Resources\Certificates\Pages\ImportCertificates;
use App\Models\Certificates\Certificate;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

class CertificateAdminTest extends CertificateTestCase
{
    public function test_create_with_the_code_from_the_file_name_and_report_file(): void
    {
        $pdf = $this->upload($this->pdf('report'), '2026090901.pdf');
        $this->actingAs($this->staff(StaffRole::CertificateManager));

        Livewire::test(CreateCertificate::class)
            ->fillForm([
                'existing_code' => '2026090901',
                'details' => ['article' => 'Ring', 'gross_weight' => '4.3'],
                'report_media_id' => $pdf->id,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $certificate = Certificate::firstOrFail();
        $this->assertSame('2026090901', $certificate->code);
        $this->assertSame(CertificateStatus::Draft, $certificate->status);
        $this->assertSame('Ring', $certificate->detail('article'));
        $this->assertSame($pdf->id, $certificate->report_media_id);
    }

    public function test_create_with_existing_code_validates_it(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(CreateCertificate::class)
            ->fillForm(['existing_code' => '2026023101'])
            ->call('create')
            ->assertHasFormErrors(['existing_code']);

        Livewire::test(CreateCertificate::class)
            ->fillForm(['existing_code' => '2022072501', 'details' => ['article' => 'Ring']])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertTrue(Certificate::where('code', '2022072501')->exists());
    }

    public function test_publish_and_change_code_actions(): void
    {
        $this->actingAs($this->admin);
        $certificate = app(\App\Actions\Certificates\CertificateManager::class)->create($this->admin, ['details' => ['article' => 'Ring']], null, '2026101005');

        Livewire::test(EditCertificate::class, ['record' => $certificate->getRouteKey()])
            ->callAction('publish')
            ->assertNotified('Certificate published');
        $this->assertSame(CertificateStatus::Published, $certificate->fresh()->status);

        Livewire::test(EditCertificate::class, ['record' => $certificate->getRouteKey()])
            ->callAction('changeCode', data: ['code' => '2026101006', 'reason' => 'Typo'])
            ->assertNotified('Code changed to 2026101006');
        $this->assertTrue(Certificate::findByCodeOrAlias('2026101005')->is($certificate));
    }

    public function test_import_page_check_and_import_flow(): void
    {
        $this->actingAs($this->staff(StaffRole::CertificateManager));
        $file = UploadedFile::fake()->createWithContent('batch.csv', "code,reference,issue_date,article\n2026111101,JOB-L1,2026-11-11,Ring\n2026111102,JOB-L2,2026-11-11,Chain\n");

        $page = Livewire::test(ImportCertificates::class)
            ->set('data.file', [$file])
            ->set('data.mode', 'create')
            ->call('check')
            ->assertHasNoErrors()
            ->assertSee('Will be created')
            ->assertSee('Import 2 row(s)');

        $this->assertSame(0, Certificate::count());

        $page->call('import')->assertSee('Import #');
        $this->assertSame(['2026111101', '2026111102'], Certificate::orderBy('code')->pluck('code')->all());
    }

    public function test_bulk_report_upload_goes_to_private_folder(): void
    {
        $this->actingAs($this->staff(StaffRole::CertificateManager));

        Livewire::test(\App\Filament\Resources\Certificates\Pages\ListCertificates::class)
            ->callAction('uploadReports', data: ['files' => [UploadedFile::fake()->createWithContent('JOB-1.pdf', file_get_contents($this->pdf('a')))]])
            ->assertHasNoActionErrors();

        $media = \App\Models\Media\MediaFile::where('original_filename', 'JOB-1.pdf')->firstOrFail();
        $this->assertFalse($media->is_public);
        $this->assertSame(config('certificates.media_folder'), $media->folder->name);
        $this->assertSame('JOB-1.pdf', $media->title, 'bulk upload never renames the file');
    }

    public function test_simple_upload_never_renames_wrong_or_duplicate_file_names_are_refused(): void
    {
        app(\App\Support\SiteSettings::class)->save(['certificate_details_enabled' => '0']);
        $this->actingAs($this->admin);

        // Wrong name: refused with a clear error, no code generated.
        $wrong = $this->upload($this->pdf('wrong'), 'my-certificate.pdf');
        Livewire::test(CreateCertificate::class)
            ->fillForm(['report_media_id' => $wrong->id])
            ->call('create')
            ->assertNotified('Certificate not created');
        $this->assertSame(0, Certificate::count());

        // Correct name: the file name becomes the code, exactly as given.
        $right = $this->upload($this->pdf('right'), '2027010101.pdf');
        Livewire::test(CreateCertificate::class)
            ->fillForm(['report_media_id' => $right->id])
            ->call('create')
            ->assertHasNoFormErrors();
        $this->assertSame('2027010101', Certificate::value('code'));
        $this->assertSame('2027010101.pdf', $right->fresh()->title);

        // Duplicate name: refused, never renamed to a new code.
        $duplicate = $this->upload($this->pdf('duplicate'), '2027010101.pdf');
        Livewire::test(CreateCertificate::class)
            ->fillForm(['report_media_id' => $duplicate->id])
            ->call('create')
            ->assertNotified('Certificate not created');
        $this->assertSame(1, Certificate::count());
    }
}
