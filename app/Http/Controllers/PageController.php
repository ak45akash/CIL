<?php

namespace App\Http\Controllers;

use App\Models\Site\SitePage;
use App\Support\Pages\PageSections;
use Illuminate\Http\Request;

class PageController extends Controller
{
    public function show(Request $request)
    {
        $key = $request->route()->defaults['page'] ?? abort(404);
        $page = SitePage::with(['heroMedia.derivatives', 'socialMedia.derivatives'])->where('key', $key)->firstOrFail();

        return $this->render($page, preview: false);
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
