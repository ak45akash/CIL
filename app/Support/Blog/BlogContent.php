<?php

namespace App\Support\Blog;

use App\Support\RichContent\LibraryImageBlock;
use App\Support\RichContent\LibraryVideoBlock;
use Filament\Forms\Components\RichEditor\RichContentRenderer;

/**
 * Turns stored editor JSON into safe HTML and plain text.
 * Filament's renderer sanitises everything except our registered blocks,
 * which render through escaped Blade views and only use public library media.
 */
final class BlogContent
{
    /** @return list<class-string> */
    public static function customBlocks(): array
    {
        return [LibraryImageBlock::class, LibraryVideoBlock::class];
    }

    public static function html(?array $body): string
    {
        if (blank($body)) {
            return '';
        }

        $html = RichContentRenderer::make($body)->customBlocks(self::customBlocks())->toHtml();

        return self::hardenLinks($html);
    }

    public static function text(?array $body): string
    {
        if (blank($body)) {
            return '';
        }

        return trim(preg_replace('/\s+/u', ' ', RichContentRenderer::make($body)->toText()) ?? '');
    }

    /** Roughly 200 words per minute, minimum 1. */
    public static function readingMinutes(?array $body): int
    {
        return max(1, (int) ceil(str_word_count(self::text($body)) / 200));
    }

    /**
     * Media file IDs used by library blocks in the body (for usage tracking).
     *
     * @return list<int>
     */
    public static function mediaIds(?array $body): array
    {
        $ids = [];
        $blockIds = [LibraryImageBlock::getId(), LibraryVideoBlock::getId()];

        $walk = function ($node) use (&$walk, &$ids, $blockIds) {
            if (! is_array($node)) {
                return;
            }

            if (($node['type'] ?? null) === 'customBlock' && in_array($node['attrs']['id'] ?? null, $blockIds, true)) {
                $id = filter_var($node['attrs']['config']['media_id'] ?? null, FILTER_VALIDATE_INT);
                $id && $ids[] = $id;
            }

            foreach ($node['content'] ?? [] as $child) {
                $walk($child);
            }
        };

        $walk($body);

        return array_values(array_unique($ids));
    }

    /** External links open safely; no referrer leakage to third parties. */
    private static function hardenLinks(string $html): string
    {
        $host = parse_url((string) config('app.url'), PHP_URL_HOST);

        return preg_replace_callback('/<a\s([^>]*)href="([^"]*)"([^>]*)>/i', function (array $m) use ($host) {
            $href = $m[2];
            $linkHost = parse_url(html_entity_decode($href), PHP_URL_HOST);
            $external = $linkHost && $linkHost !== $host;
            $attrs = preg_replace('/\s(rel|target)="[^"]*"/i', '', $m[1].$m[3]);

            return '<a '.trim($attrs).' href="'.$href.'"'.($external ? ' rel="noopener noreferrer" target="_blank"' : '').'>';
        }, $html) ?? $html;
    }
}
