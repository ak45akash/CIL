<?php

namespace App\Http\Controllers;

use App\Support\Seo\Sitemap;
use Illuminate\Http\Response;

class SeoController extends Controller
{
    public function sitemap(Sitemap $sitemap): Response
    {
        return response()->view('seo.sitemap', ['entries' => $sitemap->entries()])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    /** Staging/local sites block all crawlers so they never compete with the live site. */
    public function robots(): Response
    {
        $lines = Sitemap::indexingAllowed()
            ? [
                'User-agent: *',
                'Disallow: /admin',
                'Disallow: /staff-media/',
                'Disallow: /page-preview/',
                'Disallow: /blog/preview/',
                '',
                'Sitemap: '.route('seo.sitemap'),
            ]
            : ['User-agent: *', 'Disallow: /'];

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
