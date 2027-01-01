<?php

namespace Tests\Feature\Certificates;

use App\Enums\CertificateStatus;
use App\Enums\StaffRole;
use App\Filament\Resources\Certificates\Pages\CreateCertificate;
use App\Filament\Resources\Certificates\Pages\EditCertificate;
use App\Filament\Resources\Certificates\Pages\ImportCertificates;
use App\Filament\Resources\Certificates\Pages\ListCertificates;
use App\Models\Certificates\Certificate;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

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

        // Any format is accepted as the ID now — no YYYYMMDDNN requirement.
        Livewire::test(CreateCertificate::class)
            ->fillForm(['existing_code' => '2026023101'])
            ->call('create')
            ->assertHasNoFormErrors();
        $this->assertTrue(Certificate::where('code', '2026023101')->exists());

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

    public function test_list_delete_action_confirms_with_code_soft_deletes_and_logs_activity(): void
    {
        $certificate = app(\App\Actions\Certificates\CertificateManager::class)
            ->create($this->admin, ['details' => ['article' => 'Ring']], null, '2027010101');

        // Read-only staff never see the Delete button.
        $this->actingAs($this->staff(StaffRole::Auditor));
        Livewire::test(ListCertificates::class)
            ->assertTableActionHidden('delete', $certificate);

        $this->actingAs($this->admin);

        // The confirmation popup names this certificate and its code.
        $table = \App\Filament\Resources\Certificates\Tables\CertificatesTable::configure(
            \Filament\Tables\Table::make(new ListCertificates)
        );
        $deleteAction = collect($table->getRecordActions())->first(fn ($action) => $action->getName() === 'delete');
        $this->assertNotNull($deleteAction);
        $this->assertSame(
            'Are you sure you want to delete this certificate (2027010101)?',
            $deleteAction->record($certificate)->getModalHeading(),
        );

        $page = Livewire::test(ListCertificates::class)
            ->assertTableActionVisible('delete', $certificate)
            ->mountTableAction('delete', $certificate);

        // Cancelling the confirmation deletes nothing.
        $page->unmountTableAction();
        $this->assertFalse($certificate->fresh()->trashed());

        $page->callTableAction('delete', $certificate);

        $this->assertTrue($certificate->fresh()->trashed());
        $this->assertTrue(Certificate::withTrashed()->whereKey($certificate->id)->exists(), 'soft delete only, never hard delete');
        $this->assertTrue(Activity::query()
            ->where('log_name', 'certificates')
            ->where('event', 'deleted')
            ->where('subject_type', Certificate::class)
            ->where('subject_id', $certificate->id)
            ->where('causer_id', $this->admin->id)
            ->exists(), 'delete is recorded in the activity log');
    }

    public function test_list_view_certificate_opens_frontend_and_unpublished_preview_is_staff_only(): void
    {
        $manager = app(\App\Actions\Certificates\CertificateManager::class);
        $report = $this->upload($this->pdf('view'), '2027010301.pdf');
        $published = $manager->create($this->admin, ['report_media_id' => $report->id, 'report_public' => true], null, '2027010301');
        $manager->publish($this->admin, $published);
        $published = $published->fresh();

        $draftReport = $this->upload($this->pdf('draft'), '2027010302.pdf');
        $draft = $manager->create($this->admin, ['report_media_id' => $draftReport->id, 'report_public' => true], null, '2027010302');

        // Read-only staff see View certificate but never Delete.
        $this->actingAs($this->staff(StaffRole::Auditor));
        Livewire::test(ListCertificates::class)
            ->assertTableActionVisible('viewCertificate', $published)
            ->assertTableActionVisible('viewCertificate', $draft)
            ->assertTableActionHidden('delete', $published);

        $this->actingAs($this->admin);
        $table = \App\Filament\Resources\Certificates\Tables\CertificatesTable::configure(
            \Filament\Tables\Table::make(new ListCertificates)
        );
        $view = collect($table->getRecordActions())->first(fn ($action) => $action->getName() === 'viewCertificate');
        $this->assertNotNull($view);

        // Published: the customer frontend page (/?s=CODE) in a new tab.
        $publishedView = $view->record($published);
        $this->assertSame('View certificate', $publishedView->getLabel());
        $this->assertStringEndsWith('?s=2027010301', $publishedView->getUrl());
        $this->assertTrue($publishedView->shouldOpenUrlInNewTab());

        // Unpublished: a signed staff preview of the same frontend page.
        $previewUrl = $view->record($draft)->getUrl();
        $this->assertStringContainsString('/certificate-preview/'.$draft->id, $previewUrl);
        $this->get($previewUrl)->assertOk()->assertSee('Staff preview')->assertSee('2027010302');

        // The preview report file also stays staff-only.
        $previewReport = \Illuminate\Support\Facades\URL::temporarySignedRoute(
            'records.certificate.preview.report', now()->addHour(), ['certificate' => $draft->id]
        );
        $this->get($previewReport)->assertOk();

        // Customers still cannot see the unpublished certificate.
        config(['cil.search_enabled' => true]);
        auth()->logout();
        $this->get('/?s=2027010302')->assertOk()->assertSee('No data found');
        $this->get($previewUrl)->assertRedirect();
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

    public function test_simple_upload_never_renames_any_name_is_the_id_duplicate_is_refused(): void
    {
        app(\App\Support\SiteSettings::class)->save(['certificate_details_enabled' => '0']);
        $this->actingAs($this->admin);

        // Any format: the file name becomes the ID, exactly as given.
        $free = $this->upload($this->pdf('free'), 'my-certificate.pdf');
        Livewire::test(CreateCertificate::class)
            ->fillForm(['report_media_id' => $free->id])
            ->call('create')
            ->assertHasNoFormErrors();
        $this->assertSame('my-certificate', Certificate::value('code'));
        $this->assertSame('my-certificate.pdf', $free->fresh()->title);

        // Spaces and case are kept exactly, and search finds it as typed.
        $spaced = $this->upload($this->pdf('spaced'), 'Gold Ring 01.pdf');
        Livewire::test(CreateCertificate::class)
            ->fillForm(['report_media_id' => $spaced->id])
            ->call('create')
            ->assertHasNoFormErrors();
        $this->assertTrue(Certificate::where('code', 'Gold Ring 01')->exists());
        config(['cil.search_enabled' => true]);
        $this->get('/?s='.urlencode('Gold Ring 01'))->assertOk()->assertSee('Gold Ring 01');

        // Duplicate name: refused, never renamed to a new code.
        $duplicate = $this->upload($this->pdf('duplicate'), 'my-certificate.pdf');
        Livewire::test(CreateCertificate::class)
            ->fillForm(['report_media_id' => $duplicate->id])
            ->call('create')
            ->assertNotified('Certificate not created');
        $this->assertSame(2, Certificate::count());

        // Wrong file type (PNG, not JPEG/PDF): refused.
        $png = $this->upload($this->png(10, 10), 'png-cert.png');
        Livewire::test(CreateCertificate::class)
            ->fillForm(['report_media_id' => $png->id])
            ->call('create')
            ->assertNotified('Certificate not created');
        $this->assertSame(2, Certificate::count());
    }

    public function test_oldest_certificate_is_found_by_admin_search_and_frontend_search(): void
    {
        // A legacy record like the imported ones: file held as the item
        // image, issued years before everything else in the list.
        $image = $this->upload($this->png(10, 10), '2021102201.jpg');
        $old = new Certificate;
        $old->forceFill([
            'code' => '2021102201', 'status' => CertificateStatus::Published,
            'issue_date' => '2021-10-22', 'sequence' => 1, 'image_media_id' => $image->id, 'report_public' => true,
        ])->save();
        foreach (range(1, 30) as $i) {
            $new = new Certificate;
            $new->forceFill([
                'code' => '20261231'.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'status' => CertificateStatus::Published, 'issue_date' => '2026-12-31', 'sequence' => $i,
            ])->save();
        }
        $this->actingAs($this->admin);

        Livewire::test(ListCertificates::class)
            ->assertSee('All 31 certificates are here, from 22 Oct 2021')
            ->searchTable('2021102201')
            ->assertCanSeeTableRecords([$old]);

        config(['cil.search_enabled' => true]);
        $this->get('/?s=2021102201')->assertOk()->assertDontSee('No data found');
    }
}
