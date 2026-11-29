<?php

namespace App\Support\Media;

/** Storage layout on the media disk. Paths are internal and never shown publicly. */
final class MediaPaths
{
    public static function original(string $uuid, string $extension): string
    {
        return sprintf('originals/%s/%s/%s.%s', now()->format('Y'), substr($uuid, 0, 2), $uuid, $extension);
    }

    public static function derivative(string $uuid, string $variant, string $extension): string
    {
        return sprintf('derivatives/%s/%s/%s.%s', substr($uuid, 0, 2), $uuid, $variant, $extension);
    }

    public static function version(string $uuid, string $extension): string
    {
        return sprintf('versions/%s/%s/%s.%s', substr($uuid, 0, 2), $uuid, now()->format('Ymd-His-u'), $extension);
    }
}
