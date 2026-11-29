<?php

namespace App\Support\Seo;

use App\Enums\BlogPostState;
use App\Models\Blog\BlogPost;
use App\Models\Media\MediaFile;
use App\Models\Site\SitePage;
use App\Support\Blog\BlogContent;
use App\Support\Pages\PageSections;
use App\Support\RichContent\LibraryImageBlock;

/**
 * Explainable on-page SEO checks for one page or post. Every result says what
 * was checked and why. This is a hygiene checklist, not a ranking prediction.
 */
class SeoChecklist
{
    public const TITLE_MIN = 10;

    public const TITLE_MAX = 60;

    public const DESCRIPTION_MIN = 50;

    public const DESCRIPTION_MAX = 160;

    public function __construct(private Sitemap $sitemap) {}

    /** @return list<SeoCheck> */
    public function forPost(BlogPost $post): array
    {
        $post->loadMissing(['featuredMedia', 'socialMedia']);
        $words = str_word_count(BlogContent::text($post->body));
        $live = $post->isPubliclyVisible();

        return [
            $this->titleCheck($post->metaTitle(), filled($post->seo_title)),
            $this->descriptionCheck($post->meta_description, fallbackAvailable: filled($post->summary())),
            $this->slugCheck($post->slug),
            $this->headingsCheck($post->body, $words),
            $this->altTextCheck([
                ...($post->featuredMedia ? ['Featured image' => filled($post->featuredMedia->alt_text)] : []),
                ...$this->bodyImages($post->body),
            ]),
            $this->canonicalCheck($post->canonical_url, $post->url()),
            $this->indexingCheck((bool) $post->noindex, $live, $live ? null : 'The post is '.strtolower($post->state()->label()).', so search engines cannot see it yet.'),
            $this->socialImageCheck($post->socialImage(), fallbackIsBrand: true),
            $this->contentCheck($words, minimum: 300, unit: 'article'),
            $this->sitemapCheck($post->url(), $live && ! $post->noindex && blank($post->canonical_url)),
        ];
    }

    /** @return list<SeoCheck> */
    public function forPage(SitePage $page): array
    {
        $page->loadMissing(['heroMedia', 'socialMedia']);
        $sections = $page->sections ?? [];
        $media = PageSections::loadMedia($sections);

        $images = $page->heroMedia ? ['Page image' => filled($page->heroMedia->alt_text)] : [];
        foreach ($sections as $i => $section) {
            if (($section['type'] ?? null) === 'media_text' && ($m = $media->get((int) ($section['data']['media_id'] ?? 0)))?->isImage()) {
                $images['Section '.($i + 1).' image'] = filled($m->alt_text);
            }
            if (($section['type'] ?? null) === 'rich_text') {
                $body = $section['data']['body'] ?? null;
                $images += $this->bodyImages(is_string($body) ? json_decode($body, true) : $body, 'Section '.($i + 1).' ');
            }
        }

        return [
            $this->titleCheck($page->metaTitle(), filled($page->seo_title)),
            $this->descriptionCheck($page->meta_description, fallbackAvailable: filled($page->hero_intro)),
            SeoCheck::pass('slug', 'Readable address', "The address {$page->path()} is fixed and readable."),
            filled($page->hero_title) || filled($page->title)
                ? SeoCheck::pass('headings', 'Main heading (H1)', 'The page has exactly one main heading: “'.($page->hero_title ?: $page->title).'”.')
                : SeoCheck::fail('headings', 'Main heading (H1)', 'Add a main heading in “Top of page”.'),
            $this->altTextCheck($images),
            SeoCheck::pass('canonical', 'Canonical address', 'The page points search engines to its own address.'),
            $this->indexingCheck((bool) $page->noindex, live: true),
            $this->socialImageCheck($page->socialImage(), fallbackIsBrand: true),
            $this->pageContentCheck($page, $sections),
            $this->sitemapCheck($page->url(), ! $page->noindex),
        ];
    }

    /** @param list<SeoCheck> $checks */
    public static function summary(array $checks): array
    {
        $scored = array_filter($checks, fn (SeoCheck $c) => $c->status !== 'info');

        return [
            'passed' => count(array_filter($scored, fn (SeoCheck $c) => $c->status === 'pass')),
            'total' => count($scored),
            'problems' => count(array_filter($checks, fn (SeoCheck $c) => $c->status === 'fail')),
            'warnings' => count(array_filter($checks, fn (SeoCheck $c) => $c->status === 'warn')),
        ];
    }

    /* Individual checks */

    private function titleCheck(string $title, bool $custom): SeoCheck
    {
        $length = mb_strlen(trim($title));
        $source = $custom ? 'SEO title' : 'title (no SEO title set)';

        return match (true) {
            $length === 0 => SeoCheck::fail('title', 'Title', 'Add a title.'),
            $length < self::TITLE_MIN => SeoCheck::warn('title', 'Title', "The {$source} is only {$length} characters. Use a descriptive title of about 30–60 characters."),
            $length > self::TITLE_MAX => SeoCheck::warn('title', 'Title', "The {$source} is {$length} characters; search results usually cut titles after about ".self::TITLE_MAX.'. Set a shorter SEO title.'),
            default => SeoCheck::pass('title', 'Title', "The {$source} is {$length} characters, a good length."),
        };
    }

    private function descriptionCheck(?string $description, bool $fallbackAvailable): SeoCheck
    {
        $length = mb_strlen(trim((string) $description));

        return match (true) {
            $length === 0 && $fallbackAvailable => SeoCheck::warn('description', 'Meta description', 'Not set, so the opening text is used. Write a 120–155 character summary to control what searchers see.'),
            $length === 0 => SeoCheck::fail('description', 'Meta description', 'Not set and there is no introduction to fall back on. Add a meta description.'),
            $length < self::DESCRIPTION_MIN => SeoCheck::warn('description', 'Meta description', "Only {$length} characters. Aim for 120–155."),
            $length > self::DESCRIPTION_MAX => SeoCheck::warn('description', 'Meta description', "{$length} characters; search results usually show about ".self::DESCRIPTION_MAX.'. Shorten it.'),
            default => SeoCheck::pass('description', 'Meta description', "{$length} characters, a good length."),
        };
    }

    private function slugCheck(string $slug): SeoCheck
    {
        return match (true) {
            ! preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) => SeoCheck::fail('slug', 'Readable address', 'Use lowercase words separated by hyphens.'),
            ! preg_match('/[a-z]/', $slug) => SeoCheck::warn('slug', 'Readable address', 'The address has no words in it. Use a few words that describe the article.'),
            strlen($slug) > 75 => SeoCheck::warn('slug', 'Readable address', 'The address is long ('.strlen($slug).' characters). Shorter addresses are easier to read and share.'),
            default => SeoCheck::pass('slug', 'Readable address', "“{$slug}” is short and readable."),
        };
    }

    private function headingsCheck(?array $body, int $words): SeoCheck
    {
        $levels = [];
        $walk = function ($node) use (&$walk, &$levels) {
            if (! is_array($node)) {
                return;
            }
            if (($node['type'] ?? null) === 'heading') {
                $levels[] = (int) ($node['attrs']['level'] ?? 2);
            }
            foreach ($node['content'] ?? [] as $child) {
                $walk($child);
            }
        };
        $walk($body);

        return match (true) {
            in_array(1, $levels, true) => SeoCheck::warn('headings', 'Headings', 'The content contains a second main (H1) heading. Use H2 and H3 inside the content; the title is the H1.'),
            $levels !== [] && $levels[0] === 3 => SeoCheck::warn('headings', 'Headings', 'The first heading is an H3. Start sections with H2, then use H3 for sub-points.'),
            $levels === [] && $words > 300 => SeoCheck::warn('headings', 'Headings', "The article is {$words} words with no subheadings. Break it up with H2 headings."),
            default => SeoCheck::pass('headings', 'Headings', 'One main heading (the title)'.($levels ? ' and '.count($levels).' subheading(s) in a sensible order.' : '.')),
        };
    }

    /** @param array<string, bool> $images label => has alt text */
    private function altTextCheck(array $images): SeoCheck
    {
        if ($images === []) {
            return SeoCheck::info('alt', 'Image alt text', 'No images to check.');
        }

        $missing = array_keys(array_filter($images, fn (bool $hasAlt) => ! $hasAlt));

        return $missing === []
            ? SeoCheck::pass('alt', 'Image alt text', 'All '.count($images).' image(s) have alternative text.')
            : SeoCheck::warn('alt', 'Image alt text', 'Missing alternative text: '.implode(', ', $missing).'. Add it in the media library (or in the image block).');
    }

    /**
     * Library images used in rich content: label => has alt text (from the
     * block's override or the media library).
     *
     * @return array<string, bool>
     */
    private function bodyImages(?array $body, string $prefix = ''): array
    {
        $found = [];
        $n = 0;
        $walk = function ($node) use (&$walk, &$found, &$n, $prefix) {
            if (! is_array($node)) {
                return;
            }
            if (($node['type'] ?? null) === 'customBlock' && ($node['attrs']['id'] ?? null) === LibraryImageBlock::getId()) {
                $config = $node['attrs']['config'] ?? [];
                $media = LibraryImageBlock::media($config, publicOnly: false);
                $n++;
                if ($media) {
                    $found[$prefix.'image '.$n.' in content'] = filled($config['alt'] ?? null) || filled($media->alt_text);
                }
            }
            foreach ($node['content'] ?? [] as $child) {
                $walk($child);
            }
        };
        $walk($body);

        return $found;
    }

    private function canonicalCheck(?string $canonical, string $ownUrl): SeoCheck
    {
        if (blank($canonical) || rtrim($canonical, '/') === rtrim($ownUrl, '/')) {
            return SeoCheck::pass('canonical', 'Canonical address', 'Points search engines to this page’s own address.');
        }

        if (! filter_var($canonical, FILTER_VALIDATE_URL) || ! str_starts_with($canonical, 'https://')) {
            return SeoCheck::fail('canonical', 'Canonical address', 'The canonical URL must be a full https:// address.');
        }

        return SeoCheck::info('canonical', 'Canonical address', "Tells search engines the original is {$canonical}, so this page will not be indexed on its own. Only use this for content first published elsewhere.");
    }

    private function indexingCheck(bool $noindex, bool $live, ?string $notLiveReason = null): SeoCheck
    {
        return match (true) {
            $noindex => SeoCheck::warn('indexing', 'Search engine visibility', '“Hide from search engines” is on, so this will not appear in Google.'),
            ! $live => SeoCheck::info('indexing', 'Search engine visibility', $notLiveReason ?? 'Not public yet.'),
            ! Sitemap::indexingAllowed() => SeoCheck::info('indexing', 'Search engine visibility', 'Indexable once the site is live. This environment (staging/local) blocks all search engines in robots.txt on purpose.'),
            default => SeoCheck::pass('indexing', 'Search engine visibility', 'Search engines may index this page.'),
        };
    }

    private function socialImageCheck(?MediaFile $image, bool $fallbackIsBrand): SeoCheck
    {
        if ($image === null) {
            return SeoCheck::warn('social', 'Sharing image (Open Graph)', 'No image set, so shares show the CIL mark. Add a featured or social image (ideally 1200×630).');
        }

        if (($image->width ?? 0) < 1200 || ($image->height ?? 0) < 630) {
            return SeoCheck::warn('social', 'Sharing image (Open Graph)', "“{$image->title}” is {$image->width}×{$image->height}. Use at least 1200×630 so it looks sharp when shared.");
        }

        return SeoCheck::pass('social', 'Sharing image (Open Graph)', "Shares will show “{$image->title}”.");
    }

    private function contentCheck(int $words, int $minimum, string $unit): SeoCheck
    {
        return $words >= $minimum
            ? SeoCheck::pass('content', 'Content length', "{$words} words.")
            : SeoCheck::warn('content', 'Content length', "{$words} words. Articles of {$minimum}+ words usually answer readers’ questions more fully.");
    }

    private function pageContentCheck(SitePage $page, array $sections): SeoCheck
    {
        $text = collect($sections)->flatMap(function ($s) {
            $data = $s['data'] ?? [];
            $parts = [$data['heading'] ?? '', $data['intro'] ?? '', $data['text'] ?? ''];
            foreach ($data['items'] ?? [] as $item) {
                $parts = [...$parts, ...array_filter($item, 'is_string')];
            }
            if (($s['type'] ?? null) === 'rich_text') {
                $body = $data['body'] ?? null;
                $parts[] = BlogContent::text(is_string($body) ? json_decode($body, true) : $body);
            }

            return $parts;
        })->push($page->hero_intro ?? '')->implode(' ');

        $words = str_word_count($text);

        return match (true) {
            $sections === [] && $page->key !== 'contact' => SeoCheck::warn('content', 'Content', 'The page has no sections yet.'),
            $words < 150 && $page->key !== 'contact' => SeoCheck::warn('content', 'Content', "{$words} words of text. Pages with more helpful text tend to do better in search."),
            default => SeoCheck::pass('content', 'Content', "{$words} words across ".count($sections).' section(s).'),
        };
    }

    private function sitemapCheck(string $url, bool $shouldBeListed): SeoCheck
    {
        if (! $shouldBeListed) {
            return SeoCheck::info('sitemap', 'Sitemap', 'Not listed in sitemap.xml because it is hidden from search engines or not public.');
        }

        return $this->sitemap->contains($url)
            ? SeoCheck::pass('sitemap', 'Sitemap', 'Listed in sitemap.xml, which robots.txt points search engines to.')
            : SeoCheck::fail('sitemap', 'Sitemap', 'Should be in sitemap.xml but is missing.');
    }
}
