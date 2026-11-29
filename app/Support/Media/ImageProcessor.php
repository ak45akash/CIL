<?php

namespace App\Support\Media;

use App\Models\Media\MediaFile;
use GdImage;
use RuntimeException;

/**
 * Creates responsive WebP derivatives with GD. The original file is only
 * read, never modified. EXIF orientation is applied and metadata (including
 * GPS) is stripped from the derivatives.
 */
class ImageProcessor
{
    /** @return list<array{variant: string, width: int, height: int, mime: string, path: string}> local temp files */
    public function makeDerivatives(MediaFile $media, string $originalPath): array
    {
        if ($media->mime_type === 'image/gif') {
            return []; // resizing would drop animation; the original is served as-is
        }

        $config = config('media.images');
        $info = @getimagesize($originalPath) ?: throw new RuntimeException('The image could not be read.');
        [$width, $height] = $info;

        if ($width * $height > $config['max_pixels']) {
            throw new RuntimeException("Image is too large to resize ({$width}×{$height}). The original is kept and can still be used.");
        }

        $previousLimit = ini_get('memory_limit');
        @ini_set('memory_limit', $config['memory_limit']);

        try {
            $image = $this->load($originalPath, $info[2]);
            $image = $this->applyExifOrientation($image, $originalPath, $info[2]);
            $sourceWidth = imagesx($image);

            $widths = array_values(array_filter($config['widths'], fn (int $w) => $w < $sourceWidth));
            if ($widths === [] || max($widths) < $sourceWidth) {
                $widths[] = min($sourceWidth, max($config['widths']));
            }

            $outputs = [];
            foreach (array_unique($widths) as $targetWidth) {
                $outputs[] = $this->writeVariant($image, $targetWidth, $config);
            }

            imagedestroy($image);

            return $outputs;
        } finally {
            @ini_set('memory_limit', $previousLimit);
        }
    }

    private function load(string $path, int $type): GdImage
    {
        $image = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_PNG => @imagecreatefrompng($path),
            IMAGETYPE_WEBP => @imagecreatefromwebp($path),
            IMAGETYPE_AVIF => function_exists('imagecreatefromavif') ? @imagecreatefromavif($path) : false,
            default => false,
        };

        if (! $image instanceof GdImage) {
            throw new RuntimeException('This image format cannot be processed on this server. The original is kept.');
        }

        if (! imageistruecolor($image)) {
            imagepalettetotruecolor($image);
        }

        imagealphablending($image, false);
        imagesavealpha($image, true);

        return $image;
    }

    private function applyExifOrientation(GdImage $image, string $path, int $type): GdImage
    {
        if ($type !== IMAGETYPE_JPEG || ! function_exists('exif_read_data')) {
            return $image;
        }

        $orientation = (int) (@exif_read_data($path)['Orientation'] ?? 1);

        $rotated = match ($orientation) {
            3, 4 => imagerotate($image, 180, 0),
            5, 6 => imagerotate($image, -90, 0),
            7, 8 => imagerotate($image, 90, 0),
            default => $image,
        };

        if (in_array($orientation, [2, 4, 5, 7], true)) {
            imageflip($rotated, IMG_FLIP_HORIZONTAL);
        }

        return $rotated;
    }

    /** @return array{variant: string, width: int, height: int, mime: string, path: string} */
    private function writeVariant(GdImage $source, int $targetWidth, array $config): array
    {
        $targetHeight = (int) max(1, round(imagesy($source) * $targetWidth / imagesx($source)));
        $resized = imagecreatetruecolor($targetWidth, $targetHeight);
        imagealphablending($resized, false);
        imagesavealpha($resized, true);
        imagefill($resized, 0, 0, imagecolorallocatealpha($resized, 0, 0, 0, 127));

        if (! imagecopyresampled($resized, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, imagesx($source), imagesy($source))) {
            throw new RuntimeException('Resizing failed.');
        }

        $temp = tempnam(sys_get_temp_dir(), 'cil-img-');
        [$mime, $ok] = match ($config['format']) {
            'avif' => ['image/avif', function_exists('imageavif') && imageavif($resized, $temp, $config['quality'])],
            'jpeg', 'jpg' => ['image/jpeg', imagejpeg($resized, $temp, $config['quality'])],
            default => ['image/webp', imagewebp($resized, $temp, $config['quality'])],
        };
        imagedestroy($resized);

        if (! $ok) {
            @unlink($temp);
            throw new RuntimeException("Could not encode the {$targetWidth}px image.");
        }

        return ['variant' => "w{$targetWidth}", 'width' => $targetWidth, 'height' => $targetHeight, 'mime' => $mime, 'path' => $temp];
    }
}
