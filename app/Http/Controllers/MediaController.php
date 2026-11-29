<?php

namespace App\Http\Controllers;

use App\Models\Media\MediaFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Delivers media without exposing storage paths. Public route: only files
 * marked public and not trashed. Staff routes: authenticated and authorised.
 * Local files are sent with Range support so videos can seek.
 */
class MediaController extends Controller
{
    public function show(Request $request, string $media, string $variant)
    {
        $file = MediaFile::with('derivatives')->where('uuid', $media)->where('is_public', true)->first();
        abort_if($file === null, 404);

        $response = $this->send($file, $variant, inline: true);
        $response->setPublic();
        $response->setMaxAge($request->has('v') ? config('media.cache_seconds') : 3600);
        if ($request->has('v')) {
            $response->headers->addCacheControlDirective('immutable');
        }

        return $response;
    }

    public function preview(Request $request, string $media, string $variant)
    {
        $file = MediaFile::withTrashed()->with('derivatives')->where('uuid', $media)->firstOrFail();
        abort_unless($request->user()?->can('view', $file), 403);

        $response = $this->send($file, $variant, inline: true);
        $response->setPrivate();
        $response->setMaxAge(600);

        return $response;
    }

    public function download(Request $request, string $media)
    {
        $file = MediaFile::withTrashed()->where('uuid', $media)->firstOrFail();
        abort_unless($request->user()?->can('view', $file), 403);

        activity('media')->performedOn($file)->event('downloaded')->log('Original downloaded');

        $response = $this->send($file, 'original', inline: false);
        $response->setPrivate();

        return $response;
    }

    private function send(MediaFile $file, string $variant, bool $inline): BinaryFileResponse|StreamedResponse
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
            $response->setContentDisposition($disposition, $name, \Illuminate\Support\Str::ascii($name));
        } else {
            $response = $storage->response($path, $name, $headers, $disposition);
        }

        $response->setEtag($etag);
        $response->isNotModified(request());

        return $response;
    }
}
