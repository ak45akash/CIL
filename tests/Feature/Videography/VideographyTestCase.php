<?php

namespace Tests\Feature\Videography;

use App\Models\Imports\ImportRun;
use App\Models\Media\MediaFile;
use App\Models\User;
use App\Support\Videography\VideographyImporter;
use Database\Seeders\VideographyFieldsSeeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Feature\Media\MediaTestCase;

abstract class VideographyTestCase extends MediaTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed(VideographyFieldsSeeder::class);
        config(['media.video.ffprobe' => '/nonexistent/ffprobe', 'media.video.ffmpeg' => '/nonexistent/ffmpeg']);
    }

    /** A tiny file with an MP4 header: detected as video/mp4 from its contents. */
    protected function mp4(string $salt = 'a'): string
    {
        return $this->temp("\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom".str_repeat($salt, 64), '.mp4');
    }

    protected function uploadVideo(string $name = 'ring.mp4', string $salt = 'a'): MediaFile
    {
        return $this->upload($this->mp4($salt), $name);
    }

    protected function checkCsv(string $csv, string $mode = 'create', ?User $as = null): ImportRun
    {
        $path = 'imports/videography/'.Str::uuid().'.csv';
        Storage::disk('local')->put($path, $csv);

        $run = new ImportRun;
        $run->forceFill([
            'type' => 'videography', 'original_filename' => 'videos.csv', 'stored_path' => $path,
            'mode' => $mode, 'status' => 'previewed', 'user_id' => ($as ?? $this->admin)->id,
        ])->save();

        return app(VideographyImporter::class)->check($run)->fresh();
    }

    protected function importCsv(string $csv, string $mode = 'create', ?User $as = null): ImportRun
    {
        return app(VideographyImporter::class)->import($this->checkCsv($csv, $mode, $as))->fresh();
    }
}
