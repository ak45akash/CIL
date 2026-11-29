<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Media\MediaDerivative;
use App\Models\Media\MediaFile;
use Closure;

/** Image JSON: a default URL plus every responsive width, so apps can pick a size. */
final class ImagePayload
{
    /** For public media-library files (blog images). */
    public static function public(?MediaFile $media, ?string $alt = null): ?array
    {
        if (! $media || ! $media->is_public || $media->trashed() || ! $media->isImage()) {
            return null;
        }

        return self::build($media, fn (string $variant) => $media->publicUrl($variant), $alt);
    }

    /** For private files served through a record route; $url maps a variant to its address. */
    public static function via(MediaFile $media, Closure $url, ?string $alt = null): array
    {
        return self::build($media, $url, $alt);
    }

    private static function build(MediaFile $media, Closure $url, ?string $alt): array
    {
        $default = $media->bestDerivative(1024);

        return [
            'url' => $url($default?->variant ?? 'original'),
            'width' => $default?->width ?? $media->width,
            'height' => $default?->height ?? $media->height,
            'alt' => $alt ?? $media->alt_text ?? '',
            'sources' => $media->responsiveDerivatives()
                ->map(fn (MediaDerivative $d) => ['url' => $url($d->variant), 'width' => $d->width, 'height' => $d->height])
                ->values()->all(),
        ];
    }
}
