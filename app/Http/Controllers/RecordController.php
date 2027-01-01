<?php

namespace App\Http\Controllers;

use App\Models\Certificates\Certificate;
use App\Models\Media\MediaFile;
use App\Models\Videography\VideographyItem;
use App\Support\Media\MediaResponder;
use App\Support\Records\RecordLookup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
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
        // ?s= is the printed-QR / search-form format; ?code= stays for old links.
        $input = $request->query('s', $request->query('code'));
        if (! is_string($input) || trim($input) === '') {
            return view('pages.records.search', ['code' => null, 'matches' => [], 'missing' => false]);
        }

        $code = trim($input);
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

    /** Old /certificate/{code} addresses go to the one canonical /?s=CODE. */
    public function certificate(string $code)
    {
        $certificate = $this->lookup->certificate($code);

        return redirect()->to($certificate
            ? RecordLookup::certificateUrl($certificate)
            : RecordLookup::searchUrl(RecordLookup::normalise($code)), 301);
    }

    /** Render the certificate page at /?s=CODE (no redirect: QR URL stays). */
    public function renderCertificate(Certificate $certificate)
    {
        return $this->certificateView($certificate, preview: false);
    }

    /** Signed, staff-only preview of an unpublished certificate. */
    public function previewCertificate(Certificate $certificate)
    {
        Gate::authorize('view', $certificate);

        return $this->certificateView($certificate, preview: true);
    }

    public function previewCertificateReport(Request $request, Certificate $certificate)
    {
        Gate::authorize('view', $certificate);
        $report = $this->lookup->report($certificate);
        abort_if($report === null, 404);

        $variant = (string) $request->query('variant', 'original');
        abort_unless($variant === 'original' || ($report->isImage() && preg_match('/^w\d+$/', $variant) === 1), 404);

        return $this->file($report, $variant, private: true);
    }

    public function previewCertificateImage(Certificate $certificate, string $variant)
    {
        Gate::authorize('view', $certificate);
        $image = $this->lookup->itemImage($certificate);
        abort_if($image === null, 404);

        return $this->file($image, $variant, private: true);
    }

    private function certificateView(Certificate $certificate, bool $preview)
    {
        $certificate->load(['reportMedia.derivatives', 'imageMedia.derivatives']);

        return response()->view('pages.records.certificate', [
            'certificate' => $certificate,
            'report' => $this->lookup->report($certificate),
            'image' => $this->lookup->itemImage($certificate),
            'preview' => $preview,
        ])->header('X-Robots-Tag', 'noindex');
    }

    public function certificateReport(Request $request, string $code)
    {
        $certificate = $this->lookup->certificate($code);
        $report = $certificate ? $this->lookup->report($certificate) : null;
        abort_if($report === null || mb_strtolower($certificate->code) !== mb_strtolower($code), 404);

        // A photo report is embedded on the result page, so allow its responsive
        // web copies (?variant=w1024) — the original stays the default/full view.
        $variant = (string) $request->query('variant', 'original');
        abort_unless($variant === 'original' || ($report->isImage() && preg_match('/^w\d+$/', $variant) === 1), 404);

        return $this->file($report, $variant);
    }

    public function certificateImage(string $code, string $variant)
    {
        $certificate = $this->lookup->certificate($code);
        $image = $certificate ? $this->lookup->itemImage($certificate) : null;
        abort_if($image === null || mb_strtolower($certificate->code) !== mb_strtolower($code), 404);

        return $this->file($image, $variant);
    }

    /** Old /video/{code} addresses go to the one canonical /?s=CODE. */
    public function video(string $code)
    {
        $item = $this->lookup->video($code);

        return redirect()->to($item
            ? RecordLookup::videoUrl($item)
            : RecordLookup::searchUrl(RecordLookup::normalise($code)), 301);
    }

    /** Render the video page at /?s=CODE (no redirect: QR URL stays). */
    public function renderVideo(VideographyItem $item)
    {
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
        abort_if($video === null || mb_strtolower($item->video_code) !== mb_strtolower($code), 404);

        return $this->file($video, 'original');
    }

    public function videoPoster(string $code)
    {
        $item = $this->lookup->video($code);
        $poster = $item && mb_strtolower($item->video_code) === mb_strtolower($code) ? $this->lookup->poster($item) : null;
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

    private function file(MediaFile $media, string $variant, bool $private = false): Response
    {
        $response = app(MediaResponder::class)->send($media, $variant, inline: true);
        if ($private) {
            $response->setPrivate();
            $response->setMaxAge(0);
        } else {
            // Short public cache: an unpublished record's files must disappear quickly.
            $response->setPublic();
            $response->setMaxAge(300);
        }
        $response->headers->set('X-Robots-Tag', 'noindex');

        return $response;
    }
}
