<?php

namespace App\Http\Controllers;

use App\Models\Certificates\Certificate;
use App\Models\Media\MediaFile;
use App\Models\Videography\VideographyItem;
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
            'report' => $this->reportFor($certificate),
            'image' => $this->usable($certificate->imageMedia, 'image'),
        ]);
    }

    public function certificateReport(string $code)
    {
        $certificate = $this->lookup->certificate($code);
        $report = $certificate ? $this->reportFor($certificate) : null;
        abort_if($report === null || $certificate->code !== $code, 404);

        return $this->file($report, 'original');
    }

    public function certificateImage(string $code, string $variant)
    {
        $certificate = $this->lookup->certificate($code);
        $image = $certificate ? $this->usable($certificate->imageMedia, 'image') : null;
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
            'video' => $this->usable($item->videoMedia, 'video'),
            'poster' => $this->posterFor($item),
            'certificate' => $item->matchingCertificate()?->isPubliclyVisible() ? $item->matchingCertificate() : null,
        ]);
    }

    public function videoFile(string $code)
    {
        $item = $this->lookup->video($code);
        $video = $item ? $this->usable($item->videoMedia, 'video') : null;
        abort_if($video === null || $item->video_code !== $code, 404);

        return $this->file($video, 'original');
    }

    public function videoPoster(string $code)
    {
        $item = $this->lookup->video($code);
        $poster = $item && $item->video_code === $code ? $this->posterFor($item) : null;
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

    private function reportFor(Certificate $certificate): ?MediaFile
    {
        if (! $certificate->report_public) {
            return null;
        }

        $report = $certificate->reportMedia;

        return $report && ! $report->trashed() && ($report->isPdf() || $report->isImage()) ? $report : null;
    }

    /** @param 'image'|'video' $kind */
    private function usable(?MediaFile $media, string $kind): ?MediaFile
    {
        if (! $media || $media->trashed()) {
            return null;
        }

        return ($kind === 'image' ? $media->isImage() : $media->isVideo()) ? $media : null;
    }

    /** The chosen poster image (largest web copy up to 1600px), else the frame captured from the video. */
    private function posterFor(VideographyItem $item): ?array
    {
        if ($poster = $this->usable($item->posterMedia, 'image')) {
            return [$poster, $poster->bestDerivative(1600)?->variant ?? 'original'];
        }

        $video = $this->usable($item->videoMedia, 'video');

        return $video?->derivative('poster') ? [$video, 'poster'] : null;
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
