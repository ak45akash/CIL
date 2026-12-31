<?php

namespace Database\Seeders;

use App\Models\Site\SitePage;
use App\Support\Pages\StarterContent;
use Illuminate\Database\Seeder;

/**
 * One-time content refresh (V3): replaces the hero and sections of the
 * fixed pages with the current StarterContent — the real copy recovered
 * from the old CIL website. Run explicitly on staging/production:
 *
 *   php artisan db:seed --class=SiteContentV3Seeder
 *
 * SEO fields, hero media and noindex are preserved. Any unpublished
 * draft is cleared so the editor starts from the new live content.
 * Safe to re-run; it always writes the same starter content.
 */
class SiteContentV3Seeder extends Seeder
{
    public function run(): void
    {
        foreach (StarterContent::pages() as $key => $content) {
            $page = SitePage::where('key', $key)->first();

            if (! $page) {
                (new SitePage)->forceFill(['key' => $key, ...$content])->save();

                continue;
            }

            $page->forceFill([
                // SEO copy fills blanks only; staff edits always win.
                'seo_title' => filled($page->seo_title) ? $page->seo_title : ($content['seo_title'] ?? null),
                'meta_description' => filled($page->meta_description) ? $page->meta_description : ($content['meta_description'] ?? null),
                'title' => $content['title'],
                'hero_eyebrow' => $content['hero_eyebrow'],
                'hero_title' => $content['hero_title'],
                'hero_intro' => $content['hero_intro'],
                'sections' => $content['sections'],
                'draft' => null,
                'draft_updated_by' => null,
                'draft_updated_at' => null,
            ])->save();
        }
    }
}
