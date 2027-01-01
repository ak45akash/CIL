<?php

namespace App\Http\Controllers;

use App\Models\Site\SitePage;
use App\Support\Pages\PageSections;
use App\Support\Records\RecordLookup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class PageController extends Controller
{
    public function show(Request $request)
    {
        $key = $request->route()->defaults['page'] ?? abort(404);

        // Printed QR codes point at /?s=CODE: one simple search — a code with
        // V is a video, without V it is a certificate/report.
        if ($key === 'home' && RecordLookup::isLive()) {
            $input = $request->query('s');
            if (is_string($input) && trim($input) !== '') {
                return $this->searchFromHome($request, $input);
            }
        }
        $page = SitePage::with(['heroMedia.derivatives', 'socialMedia.derivatives'])->where('key', $key)->firstOrFail();

        return $this->render($page, preview: false);
    }

    private function searchFromHome(Request $request, string $input)
    {
        // Same ceiling as the /verify search, so code guessing stays slow.
        $limitKey = 'records:'.$request->ip();
        abort_if(RateLimiter::tooManyAttempts($limitKey, 30), 429);
        RateLimiter::hit($limitKey, 60);

        // IDs are file names kept exactly (spaces/case included): search
        // with the raw input; RecordLookup also tries the old tidy forms.
        $code = trim($input);
        $matches = app(RecordLookup::class)->find($code);

        // Only needed if one code exists as both certificate and video (the
        // choice page links here); printed QR codes never carry it.
        $type = $request->query('type');
        if (in_array($type, ['certificate', 'video'], true)) {
            $matches = array_values(array_filter($matches, fn ($m) => $m->type === $type));
        }

        if (count($matches) === 1) {
            // Render here, at /?s=CODE — printed QR codes must not redirect
            // to any other address format.
            $records = app(RecordController::class);

            return $matches[0]->type === 'certificate'
                ? $records->renderCertificate($matches[0]->record)
                : $records->renderVideo($matches[0]->record);
        }

        return response()->view('pages.records.search', [
            'code' => mb_substr($code, 0, RecordLookup::MAX_LENGTH),
            'matches' => $matches,
            'missing' => $matches === [],
        ]);
    }

    /** Signed, staff-only preview of a page's unpublished draft. */
    public function preview(Request $request, string $page)
    {
        $sitePage = SitePage::where('key', $page)->firstOrFail();
        abort_unless($request->user()?->can('view', $sitePage), 403);

        $draft = $sitePage->withDraftApplied();
        $draft->load(['heroMedia.derivatives', 'socialMedia.derivatives']);

        return $this->render($draft, preview: true)
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Cache-Control', 'private, no-store');
    }

    private function render(SitePage $page, bool $preview)
    {
        $sections = array_values(array_filter(
            $page->sections ?? [],
            fn ($s) => in_array($s['type'] ?? null, PageSections::TYPES, true),
        ));

        return response()->view('pages.site-page', [
            'page' => $page,
            'sections' => $sections,
            'media' => PageSections::loadMedia($sections),
            'preview' => $preview,
            'isContact' => $page->key === 'contact',
        ]);
    }
}
