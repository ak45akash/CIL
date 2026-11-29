<?php

namespace App\Http\Controllers;

use App\Models\Media\MediaFile;
use App\Support\Media\MediaResponder;
use App\Support\Records\RecordLookup;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Public search and result pages for certificates/reports and product videos.
 * Only published records are shown; anything else gets the same "no matching
 * public record" answer, so drafts and deleted records cannot be detected.
 */
class RecordController extends Controller
{
    public function __construct(private readonly RecordLookup $lookup) {}

    public function search(Request $request)
    {
        $input = $request->query('code');
        if (! is_string($input) || trim($input) === '') {
            return view('pages.records.search', ['code' => null, 'matches' => [], 'missing' => false]);
        }

        $code = RecordLookup::normalise($input);
        $matches = $this->lookup->find($code);

        if (count($matches) === 1) {
            return redirect()->to($matches[0]->url);
        }

        return response()->view('pages.records.search', [
            'code' => mb_substr($code, 0, RecordLookup::MAX_LENGTH),
            'matches' => $matches,
            'missing' => $matches === [],
        ]);
    }

    public function certificate(string $code)
    {
        $certificate = $this->lookup->certificate($code);
        if (! $certificate) {
            return $this->notFound($code);
        }

        // Old codes (aliases) and untidy input go to the one canonical address.
        if ($certificate->code !== $code) {
            return redirect()->to(RecordLookup::certificateUrl($certificate), 301);
        }

        $certificate->load(['reportMedia', 'imageMedia.derivatives']);

        return view('pages.records.certificate', [
            'certificate' => $certificate,
            'report' => $this->lookup->report($certificate),
            'image' => $this->lookup->itemImage($certificate),
        ]);
    }

    public function certificateReport(string $code)
    {
        $certificate = $this->lookup->certificate($code);
        $report = $certificate ? $this->lookup->report($certificate) : null;
        abort_if($report === null || $certificate->code !== $code, 404);

        return $this->file($report, 'original');
    }

    public function certificateImage(string $code, string $variant)
    {
        $certificate = $this->lookup->certificate($code);
        $image = $certificate ? $this->lookup->itemImage($certificate) : null;
        abort_if($image === null || $certificate->code !== $code, 404);

        return $this->file($image, $variant);
    }

    public function video(string $code)
    {
        $item = $this->lookup->video($code);
        if (! $item) {
            return $this->notFound($code);
        }

        if ($item->video_code !== $code) {
            return redirect()->to(RecordLookup::videoUrl($item), 301);
        }

        $item->load(['videoMedia.derivatives', 'posterMedia.derivatives']);

        return view('pages.records.video', [
            'item' => $item,
            'video' => $this->lookup->videoFile($item),
            'poster' => $this->lookup->poster($item),
            'certificate' => $this->lookup->linkedCertificate($item),
        ]);
    }

    public function videoFile(string $code)
    {
        $item = $this->lookup->video($code);
        $video = $item ? $this->lookup->videoFile($item) : null;
        abort_if($video === null || $item->video_code !== $code, 404);

        return $this->file($video, 'original');
    }

    public function videoPoster(string $code)
    {
        $item = $this->lookup->video($code);
        $poster = $item && $item->video_code === $code ? $this->lookup->poster($item) : null;
        abort_if($poster === null, 404);

        return $this->file(...$poster);
    }

    /* Helpers */

    private function notFound(string $code): Response
    {
        $code = RecordLookup::normalise($code);

        return response()->view('pages.records.search', [
            'code' => RecordLookup::isPlausible($code) ? $code : null,
            'matches' => [],
            'missing' => true,
        ], 404);
    }

    private function file(MediaFile $media, string $variant): Response
    {
        $response = app(MediaResponder::class)->send($media, $variant, inline: true);
        // Short public cache: an unpublished record's files must disappear quickly.
        $response->setPublic();
        $response->setMaxAge(300);
        $response->headers->set('X-Robots-Tag', 'noindex');

        return $response;
    }
}
