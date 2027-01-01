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
}
