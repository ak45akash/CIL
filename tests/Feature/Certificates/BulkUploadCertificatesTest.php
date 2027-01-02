<?php

namespace Tests\Feature\Certificates;

use App\Actions\Certificates\BulkUploadCertificates;
use App\Enums\CertificateStatus;
use App\Filament\AvatarProviders\InitialsAvatarProvider;
use App\Models\Certificates\Certificate;
use App\Models\Media\MediaFile;
use App\Models\User;
use App\Support\StaffGreeting;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;

class BulkUploadCertificatesTest extends CertificateTestCase
{
    private function jpeg(int $seed): string
    {
        $image = imagecreatetruecolor(800, 500);
        imagefill($image, 0, 0, imagecolorallocate($image, $seed % 200, 40, 90));
        imagestring($image, 5, 50, 50, 'DEMO '.$seed, imagecolorallocate($image, 255, 255, 255));
        $path = tempnam(sys_get_temp_dir(), 'cil-bulk-').'.jpg';
        imagejpeg($image, $path, 85);
        imagedestroy($image);

        return $path;
    }

    public function test_bulk_upload_creates_and_publishes_each_certificate_by_file_name(): void
    {
        $files = [];
        foreach (range(1, 5) as $i) {
            $files[] = ['path' => $this->jpeg($i * 17), 'name' => "BULK-DEMO-{$i}.jpg"];
        }

        $result = app(BulkUploadCertificates::class)->handle($this->admin, $files);

        $this->assertCount(5, $result['created']);
        $this->assertSame([], $result['failed']);
        foreach (range(1, 5) as $i) {
            $certificate = Certificate::where('code', "BULK-DEMO-{$i}")->first();
            $this->assertNotNull($certificate);
            $this->assertSame(CertificateStatus::Published, $certificate->status);
            $this->assertSame("BULK-DEMO-{$i}.jpg", $certificate->reportMedia->original_filename);
            $this->assertFalse($certificate->reportMedia->is_public);
        }
    }

    public function test_bulk_upload_refuses_duplicate_id_but_uploads_the_rest(): void
    {
        $first = app(BulkUploadCertificates::class)->handle($this->admin, [
            ['path' => $this->jpeg(3), 'name' => 'BULK-DEMO-DUP.jpg'],
        ]);
        $this->assertCount(1, $first['created']);

        $result = app(BulkUploadCertificates::class)->handle($this->admin, [
            ['path' => $this->jpeg(99), 'name' => 'BULK-DEMO-DUP.jpg'],
            ['path' => $this->jpeg(55), 'name' => 'BULK-DEMO-NEW.jpg'],
        ]);

        $this->assertCount(1, $result['created']);
        $this->assertCount(1, $result['failed']);
        $this->assertStringContainsString('already exists', $result['failed'][0]);
        $this->assertSame(1, Certificate::where('code', 'BULK-DEMO-DUP')->count());
        $this->assertNotNull(Certificate::where('code', 'BULK-DEMO-NEW')->first());
        // The refused duplicate file does not linger in the library.
        $this->assertSame(2, MediaFile::withTrashed()->count());
    }

    public function test_initials_avatar_is_local_and_greeting_uses_first_name(): void
    {
        $user = new User(['name' => 'Akashdeep Kancha']);
        $url = (new InitialsAvatarProvider)->get($user);

        $this->assertStringStartsWith('data:image/svg+xml;base64,', $url);
        $this->assertStringNotContainsString('ui-avatars.com', $url);
        $this->assertStringContainsString('AK', base64_decode(substr($url, strlen('data:image/svg+xml;base64,'))));

        $this->assertSame('Good morning, Akashdeep', StaffGreeting::for('Akashdeep Kancha', Carbon::create(2027, 1, 1, 9, 0)));
        $this->assertSame('Good afternoon, Akashdeep', StaffGreeting::for('Akashdeep Kancha', Carbon::create(2027, 1, 1, 14, 0)));
        $this->assertSame('Good evening, Akashdeep', StaffGreeting::for('Akashdeep Kancha', Carbon::create(2027, 1, 1, 20, 0)));
    }

    public function test_bulk_upload_page_shows_progress_list_and_limits(): void
    {
        $this->actingAs($this->admin)
            ->get('/admin/certificates/bulk-upload')
            ->assertOk()
            ->assertSee('Bulk upload certificates')
            ->assertSee('Upload progress')
            ->assertSee('uploaded')
            ->assertSee('100')
            ->assertSee('JPEG up to')
            ->assertSee('PDF up to')
            ->assertSee('per file');
    }

    public function test_bulk_one_endpoint_reports_each_file_on_its_own(): void
    {
        // One good file: created, published, frontend address returned.
        $good = new UploadedFile($this->jpeg(21), 'BULK-ONE-1.jpg', 'image/jpeg', null, true);
        $this->actingAs($this->admin)
            ->postJson(route('admin.certificates.bulk-one'), ['file' => $good])
            ->assertOk()
            ->assertJsonPath('status', 'created')
            ->assertJsonPath('code', 'BULK-ONE-1')
            ->assertJsonPath('name', 'BULK-ONE-1.jpg');

        $certificate = Certificate::where('code', 'BULK-ONE-1')->first();
        $this->assertNotNull($certificate);
        $this->assertSame(CertificateStatus::Published, $certificate->status);

        // Same ID again: fails with the reason, nothing renamed or duplicated.
        $duplicate = new UploadedFile($this->jpeg(77), 'BULK-ONE-1.jpg', 'image/jpeg', null, true);
        $this->actingAs($this->admin)
            ->postJson(route('admin.certificates.bulk-one'), ['file' => $duplicate])
            ->assertOk()
            ->assertJsonPath('status', 'failed')
            ->assertJson(fn ($json) => $json->where('message', fn ($m) => str_contains($m, 'already exists'))->etc());
        $this->assertSame(1, Certificate::where('code', 'BULK-ONE-1')->count());

        // Wrong type (PNG): fails with the reason, and the batch can carry on.
        $png = new UploadedFile($this->png(200, 120), 'BULK-ONE-2.png', 'image/png', null, true);
        $this->actingAs($this->admin)
            ->postJson(route('admin.certificates.bulk-one'), ['file' => $png])
            ->assertOk()
            ->assertJsonPath('status', 'failed')
            ->assertJson(fn ($json) => $json->where('message', fn ($m) => str_contains($m, 'JPEG'))->etc());
        $this->assertNull(Certificate::where('code', 'BULK-ONE-2')->first());

        $next = new UploadedFile($this->jpeg(33), 'BULK-ONE-3.jpg', 'image/jpeg', null, true);
        $this->actingAs($this->admin)
            ->postJson(route('admin.certificates.bulk-one'), ['file' => $next])
            ->assertOk()
            ->assertJsonPath('status', 'created');
    }

    public function test_bulk_one_endpoint_refuses_guests_and_staff_without_permission(): void
    {
        $file = fn () => new UploadedFile($this->jpeg(9), 'BULK-ONE-X.jpg', 'image/jpeg', null, true);

        $this->postJson(route('admin.certificates.bulk-one'), ['file' => $file()])->assertUnauthorized();

        $auditor = $this->staff(\App\Enums\StaffRole::Auditor);
        $this->actingAs($auditor)
            ->postJson(route('admin.certificates.bulk-one'), ['file' => $file()])
            ->assertForbidden()
            ->assertJsonPath('status', 'failed');

        $this->assertNull(Certificate::where('code', 'BULK-ONE-X')->first());
    }

    public function test_handle_returns_a_result_row_for_every_file(): void
    {
        $result = app(BulkUploadCertificates::class)->handle($this->admin, [
            ['path' => $this->jpeg(41), 'name' => 'BULK-ROW-1.jpg'],
            ['path' => $this->png(160, 100), 'name' => 'BULK-ROW-2.png'],
            ['path' => $this->jpeg(42), 'name' => 'BULK-ROW-1.jpg'],
        ]);

        $this->assertCount(1, $result['created']);
        $this->assertCount(2, $result['failed']);
        $this->assertSame(['created', 'failed', 'failed'], array_column($result['results'], 'status'));
        $this->assertSame('BULK-ROW-1', $result['results'][0]['code']);
        $this->assertStringContainsString('JPEG', $result['results'][1]['message']);
        $this->assertStringContainsString('already exists', $result['results'][2]['message']);
    }

    public function test_ten_demo_certificates_with_one_duplicate_and_one_wrong_type(): void
    {
        $statuses = [];

        foreach (range(1, 10) as $i) {
            $file = new UploadedFile($this->jpeg($i * 13), "BULK-DEMO-TEN-{$i}.jpg", 'image/jpeg', null, true);
            $statuses[] = $this->actingAs($this->admin)
                ->postJson(route('admin.certificates.bulk-one'), ['file' => $file])
                ->assertOk()->json('status');
        }

        $duplicate = new UploadedFile($this->jpeg(201), 'BULK-DEMO-TEN-1.jpg', 'image/jpeg', null, true);
        $duplicateResponse = $this->actingAs($this->admin)
            ->postJson(route('admin.certificates.bulk-one'), ['file' => $duplicate])->assertOk();
        $statuses[] = $duplicateResponse->json('status');

        $wrongType = new UploadedFile($this->png(220, 140), 'BULK-DEMO-TEN-X.png', 'image/png', null, true);
        $wrongTypeResponse = $this->actingAs($this->admin)
            ->postJson(route('admin.certificates.bulk-one'), ['file' => $wrongType])->assertOk();
        $statuses[] = $wrongTypeResponse->json('status');

        $this->assertSame(array_merge(array_fill(0, 10, 'created'), ['failed', 'failed']), $statuses);
        $this->assertStringContainsString('already exists', $duplicateResponse->json('message'));
        $this->assertStringContainsString('JPEG', $wrongTypeResponse->json('message'));
        $this->assertSame(10, Certificate::where('code', 'like', 'BULK-DEMO-TEN-%')->count());

        // A successful one opens on the frontend exactly as a customer sees it.
        $this->get('/?s=BULK-DEMO-TEN-1')->assertOk()->assertSee('Terms');
    }
}
