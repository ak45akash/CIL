<?php

namespace App\Support\Media;

use App\Models\Media\MediaFile;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * Reads video duration/dimensions and extracts a poster frame when FFmpeg is
 * available. It never re-encodes the video itself: transcoding waits until
 * hosting support is confirmed (see project plan).
 */
class VideoProcessor
{
    public function __construct(private MediaInspector $inspector) {}

    /** @return array{probe: ?array, poster: ?array{variant: string, width: ?int, height: ?int, mime: string, path: string}} */
    public function process(MediaFile $media, string $originalPath): array
    {
        $probe = $this->inspector->probeVideo($originalPath);

        return ['probe' => $probe, 'poster' => $this->poster($originalPath, $probe)];
    }

    private function poster(string $path, ?array $probe): ?array
    {
        $ffmpeg = $this->inspector->binary('ffmpeg');

        if ($ffmpeg === null) {
            return null;
        }

        $at = (float) config('media.video.poster_at_seconds', 1.0);
        if (($probe['duration'] ?? null) !== null && $probe['duration'] <= $at) {
            $at = 0.0;
        }

        $temp = tempnam(sys_get_temp_dir(), 'cil-poster-').'.jpg';

        try {
            (new Process([$ffmpeg, '-v', 'error', '-y', '-ss', (string) $at, '-i', $path, '-frames:v', '1', '-q:v', '3', $temp]))
                ->setTimeout(120)
                ->mustRun();
        } catch (Throwable) {
            @unlink($temp);

            return null;
        }

        if (! is_file($temp) || filesize($temp) === 0) {
            return null;
        }

        $size = @getimagesize($temp) ?: [null, null];

        return ['variant' => 'poster', 'width' => $size[0], 'height' => $size[1], 'mime' => 'image/jpeg', 'path' => $temp];
    }
}
