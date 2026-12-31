<?php

namespace Database\Seeders;

use App\Support\SiteSettings;

/**
 * V3.1 content enrichment: refreshes the fixed pages to the current
 * StarterContent (Wayback-recovered services, About copy, fee band) and
 * fills blank contact settings with the real archived details
 * (SCO 54 Sector 23C Chandigarh; phone/email since updated, see V5 seeder).
 * Contact values staff have already entered are never overwritten.
 * Safe to re-run. Run explicitly on staging/production:
 *
 *   php artisan db:seed --class=SiteContentV31Seeder --force
 */
class SiteContentV31Seeder extends SiteContentV3Seeder
{
    public function run(): void
    {
        parent::run();

        app(SiteSettings::class)->fillMissingContactDefaults();
    }
}
