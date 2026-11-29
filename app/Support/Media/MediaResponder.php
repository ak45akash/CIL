<?php

namespace App\Support\Media;

use App\Models\Media\MediaFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Sends a media file (or one of its web copies) without exposing storage paths.
 * Local files go out as BinaryFileResponse, which supports Range so videos can seek.
 * Callers decide who may see the file and set caching.
 */
final class MediaResponder
{
    public function send(MediaFile $file, string $variant = 'original', bool $inline = true): BinaryFileResponse|StreamedResponse
    {
        if ($variant === 'original') {
            [$disk, $path, $mime, $etag] = [$file->disk, $file->path, $file->mime_type, $file->sha256];
        } else {
            $derivative = $file->derivative($variant);
            abort_if($derivative === null, 404);
            [$disk, $path, $mime, $etag] = [$derivative->disk, $derivative->path, $derivative->mime_type, $derivative->sha256];
        }

        $storage = Storage::disk($disk);
        abort_unless($storage->exists($path), 404);

        $disposition = $inline ? ResponseHeaderBag::DISPOSITION_INLINE : ResponseHeaderBag::DISPOSITION_ATTACHMENT;
        $name = $file->downloadName($variant);
        $headers = [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            // Uploaded files can never run scripts in the site's origin.
            'Content-Security-Policy' => "default-src 'none'; img-src 'self'; media-src 'self'; style-src 'unsafe-inline'; sandbox",
        ];

        if (config("filesystems.disks.{$disk}.driver") === 'local') {
            $response = response()->file($storage->path($path), $headers);
            $response->setContentDisposition($disposition, $name, Str::ascii($name));
        } else {
            $response = $storage->response($path, $name, $headers, $disposition);
        }

        $response->setEtag($etag);
        $response->isNotModified(request());

        return $response;
    }
}
