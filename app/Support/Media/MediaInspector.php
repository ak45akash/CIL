<?php

namespace App\Support\Media;

use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Throwable;

/** Reads facts about a local file without modifying it. */
class MediaInspector
{
    /** MIME type from the file's contents (magic bytes), not its name. */
    public function mimeType(string $path): string
    {
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($path);

        // Some libmagic builds report MP4/MOV variants differently.
        return match ($mime) {
            'video/x-m4v', 'application/mp4' => 'video/mp4',
            default => $mime,
        };
    }

    public function sha256(string $path): string
    {
        return hash_file('sha256', $path);
    }

    /** @return array{width: int, height: int}|null */
    public function imageDimensions(string $path): ?array
    {
        $info = @getimagesize($path);

        if (! $info) {
            return null;
        }

        [$width, $height] = $info;

        // EXIF orientations 5-8 rotate the image by 90°: report what viewers see.
        if (function_exists('exif_read_data') && ($info[2] ?? null) === IMAGETYPE_JPEG) {
            $orientation = (int) (@exif_read_data($path)['Orientation'] ?? 1);
            if ($orientation >= 5 && $orientation <= 8) {
                [$width, $height] = [$height, $width];
            }
        }

        return ['width' => (int) $width, 'height' => (int) $height];
    }

    public function ffprobeAvailable(): bool
    {
        return $this->binary('ffprobe') !== null;
    }

    public function ffmpegAvailable(): bool
    {
        return $this->binary('ffmpeg') !== null;
    }

    /** @return array{width: ?int, height: ?int, duration: ?float}|null */
    public function probeVideo(string $path): ?array
    {
        $ffprobe = $this->binary('ffprobe');

        if ($ffprobe === null) {
            return null;
        }

        try {
            $process = new Process([
                $ffprobe, '-v', 'error', '-print_format', 'json',
                '-show_entries', 'format=duration:stream=codec_type,width,height', $path,
            ]);
            $process->setTimeout(60)->mustRun();
            $data = json_decode($process->getOutput(), true, flags: JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            return null;
        }

        $video = collect($data['streams'] ?? [])->firstWhere('codec_type', 'video') ?? [];

        return [
            'width' => isset($video['width']) ? (int) $video['width'] : null,
            'height' => isset($video['height']) ? (int) $video['height'] : null,
            'duration' => isset($data['format']['duration']) ? round((float) $data['format']['duration'], 3) : null,
        ];
    }

    public function binary(string $name): ?string
    {
        $configured = (string) config("media.video.{$name}", $name);

        if (str_contains($configured, DIRECTORY_SEPARATOR)) {
            return is_executable($configured) ? $configured : null;
        }

        return (new ExecutableFinder)->find($configured, null, ['/opt/homebrew/bin', '/usr/local/bin', '/usr/bin']);
    }
}
