<?php

namespace App\Support\Seo;

use App\Support\Records\RecordLookup;
use App\Models\Blog\BlogCategory;
use App\Models\Blog\BlogPost;
use App\Models\Site\SitePage;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** Public, indexable URLs for sitemap.xml (and the SEO checklist). */
class Sitemap
{
    /** @return Collection<int, array{loc: string, lastmod: ?string}> */
    public function entries(): Collection
    {
        $pages = SitePage::where('noindex', false)->get()
            ->map(fn (SitePage $p) => ['loc' => $p->url(), 'lastmod' => ($p->published_at ?? $p->updated_at)?->toAtomString()]);

        $latestPost = BlogPost::visible()->max('updated_at');
        $blog = collect([['loc' => route('blog.index'), 'lastmod' => $latestPost ? Carbon::parse($latestPost)->toAtomString() : null]]);

        $posts = BlogPost::visible()->where('noindex', false)
            ->where(fn ($q) => $q->whereNull('canonical_url')->orWhere('canonical_url', ''))
            ->latest('published_at')->get(['id', 'slug', 'updated_at'])
            ->map(fn (BlogPost $p) => ['loc' => $p->url(), 'lastmod' => $p->updated_at?->toAtomString()]);

        $categories = BlogCategory::whereHas('posts', fn ($q) => $q->visible())->get()
            ->map(fn (BlogCategory $c) => ['loc' => route('blog.category', $c), 'lastmod' => null]);

        // The search page is listed; individual result pages are not (noindex by default).
        $search = RecordLookup::isLive() ? collect([['loc' => route('records.search'), 'lastmod' => null]]) : collect();

        return $pages->concat($search)->concat($blog)->concat($posts)->concat($categories)->values();
    }

    public function contains(string $url): bool
    {
        return $this->entries()->contains('loc', $url);
    }

    public static function indexingAllowed(): bool
    {
        $override = config('cil.allow_indexing');

        return $override === null ? app()->isProduction() : (bool) $override;
    }
}
