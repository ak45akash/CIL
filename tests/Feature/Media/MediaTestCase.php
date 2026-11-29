<?php

namespace Tests\Feature\Media;

use App\Actions\Media\StoreMediaFile;
use App\Enums\StaffRole;
use App\Models\Media\MediaFile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

abstract class MediaTestCase extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    /** @var list<string> */
    private array $tempFiles = [];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('media');
        config(['media.process_async' => false]);
        $this->seedAccess();
        $this->admin = $this->staff(StaffRole::SuperAdmin);
    }

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $file) {
            @unlink($file);
        }

        parent::tearDown();
    }

    protected function temp(string $contents, string $suffix = ''): string
    {
        $path = tempnam(sys_get_temp_dir(), 'cil-test-').$suffix;
        file_put_contents($path, $contents);

        return $this->tempFiles[] = $path;
    }

    protected function png(int $width, int $height, array $rgb = [139, 97, 5]): string
    {
        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, imagecolorallocate($image, ...$rgb));
        imagefilledrectangle($image, 0, 0, intdiv($width, 3), intdiv($height, 3), imagecolorallocate($image, 255, 255, 255));
        $path = tempnam(sys_get_temp_dir(), 'cil-test-').'.png';
        imagepng($image, $path);
        imagedestroy($image);

        return $this->tempFiles[] = $path;
    }

    protected function pdf(string $text = 'CIL sample report'): string
    {
        $body = "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Kids[3 0 R]/Count 1>>endobj\n"
            ."3 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 200 200]>>endobj\n% {$text}\ntrailer<</Root 1 0 R>>\n%%EOF\n";

        return $this->temp($body, '.pdf');
    }

    protected function upload(string $path, string $name = 'photo.png', ?User $as = null, array $attributes = [], bool $allowDuplicate = false): MediaFile
    {
        return app(StoreMediaFile::class)->handle($as ?? $this->admin, $path, $name, $attributes, $allowDuplicate);
    }
}
