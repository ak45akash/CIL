<?php

namespace App\Http\Controllers;

use App\Models\Media\MediaFile;
use Illuminate\Http\Request;
use App\Support\Media\MediaResponder;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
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
        return app(MediaResponder::class)->send($file, $variant, $inline);
    }
}
