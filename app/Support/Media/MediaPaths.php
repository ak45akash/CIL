<?php

namespace App\Support\Media;

use Carbon\CarbonInterface;

/**
 * Storage layout on the media disk. Paths are internal and never shown publicly.
 *
 * Files are sorted WordPress-style by upload year and month so the library
 * stays browsable as it grows:
 *   originals/2026/12/<uuid>.<ext>
 *   derivatives/2026/12/<uuid>/<variant>.<ext>
 *   versions/2026/12/<uuid>/<timestamp>.<ext>
 *
 * Derivatives use the media file's own upload month, so every file belonging
 * to one upload stays in the same month folder even if it is reprocessed
 * later. Older files keep their stored path in the database and keep working
 * untouched; only new writes use this layout.
 */
final class MediaPaths
{
    public static function original(string $uuid, string $extension, ?CarbonInterface $uploadedAt = null): string
    {
        return sprintf('originals/%s/%s.%s', self::monthFolder($uploadedAt), $uuid, $extension);
    }

    public static function derivative(string $uuid, string $variant, string $extension, ?CarbonInterface $uploadedAt = null): string
    {
        return sprintf('derivatives/%s/%s/%s.%s', self::monthFolder($uploadedAt), $uuid, $variant, $extension);
    }

    public static function version(string $uuid, string $extension, ?CarbonInterface $uploadedAt = null): string
    {
        $at = $uploadedAt ?? now();

        return sprintf('versions/%s/%s/%s.%s', self::monthFolder($at), $uuid, $at->format('Ymd-His-u'), $extension);
    }

    private static function monthFolder(?CarbonInterface $uploadedAt): string
    {
        return ($uploadedAt ?? now())->format('Y/m');
    }
}
