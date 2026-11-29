<?php

namespace App\Filament\Pages;

use App\Filament\Resources\BlogPosts\BlogPostResource;
use App\Filament\Resources\SitePages\SitePageResource;
use App\Models\Blog\BlogPost;
use App\Models\Site\SitePage;
use App\Support\Seo\SeoChecklist;
use App\Support\Seo\Sitemap;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/** Site-wide view of the on-page SEO checklist for every page and blog post. */
class SeoChecklistPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMagnifyingGlassCircle;

    protected static string|UnitEnum|null $navigationGroup = 'System';

    protected static ?string $navigationLabel = 'SEO checklist';

    protected static ?string $title = 'SEO checklist';

    protected static ?string $slug = 'seo';

    protected string $view = 'filament.pages.seo-checklist';

    public string $filter = 'all'; // all | attention

    public static function canAccess(): bool
    {
        return auth()->user()?->can('system.seo') ?? false;
    }

    public function getSubheading(): ?string
    {
        return 'Explains, page by page, what is in good shape and what to improve. This is a hygiene checklist, not a Google ranking score.';
    }

    /** @return list<array{type: string, title: string, url: ?string, edit: ?string, checks: array, summary: array}> */
    public function rows(): array
    {
        $checklist = app(SeoChecklist::class);
        $rows = [];

        foreach (SitePage::with(['heroMedia', 'socialMedia'])->orderBy('id')->get() as $page) {
            $checks = $checklist->forPage($page);
            $rows[] = ['type' => 'Page', 'title' => $page->title, 'url' => $page->url(), 'edit' => SitePageResource::getUrl('edit', ['record' => $page]), 'checks' => $checks, 'summary' => SeoChecklist::summary($checks)];
        }

        foreach (BlogPost::with(['featuredMedia', 'socialMedia'])->latest('updated_at')->limit(200)->get() as $post) {
            $checks = $checklist->forPost($post);
            $rows[] = ['type' => 'Blog · '.$post->state()->label(), 'title' => $post->title, 'url' => $post->isPubliclyVisible() ? $post->url() : null, 'edit' => BlogPostResource::getUrl('edit', ['record' => $post]), 'checks' => $checks, 'summary' => SeoChecklist::summary($checks)];
        }

        if ($this->filter === 'attention') {
            $rows = array_values(array_filter($rows, fn ($r) => $r['summary']['problems'] + $r['summary']['warnings'] > 0));
        }

        return $rows;
    }

    /** Site-wide checks (robots.txt / sitemap). */
    public function siteChecks(): array
    {
        return [
            'indexing' => Sitemap::indexingAllowed(),
            'sitemap_url' => route('seo.sitemap'),
            'robots_url' => route('seo.robots'),
            'sitemap_count' => app(Sitemap::class)->entries()->count(),
        ];
    }
}
