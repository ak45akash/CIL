<?php

namespace Database\Seeders;

use App\Models\Site\SitePage;
use App\Support\Pages\StarterContent;
use App\Support\SiteSettings;
use Illuminate\Database\Seeder;

/**
 * Creates the fixed website pages with the approved starter copy
 * (StarterContent). Safe to run on every deploy: existing pages are
 * never touched. To refresh existing pages to the current starter
 * copy, run SiteContentV3Seeder instead.
 */
class SitePagesSeeder extends Seeder
{
    public function run(): void
    {
        // Real archived contact details, only where staff have left blanks.
        app(SiteSettings::class)->fillMissingContactDefaults();

        foreach (StarterContent::pages() as $key => $content) {
            if (SitePage::where('key', $key)->exists()) {
                continue;
            }

            (new SitePage)->forceFill(['key' => $key, ...$content])->save();
        }
    }
}
