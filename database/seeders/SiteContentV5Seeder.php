<?php

namespace Database\Seeders;

use App\Support\SiteSettings;

/**
 * V5 refresh: header Search button + theme dropdown content, and the real
 * phone/WhatsApp number confirmed by Akash (9878788318, same for both).
 * Unlike the blank-fill defaults, this seeder forces phone and WhatsApp to
 * the confirmed number so staging settings holding the archived number or
 * the old dummy are corrected. Safe to re-run.
 *
 *   php artisan db:seed --class=SiteContentV5Seeder --force
 */
class SiteContentV5Seeder extends SiteContentV4Seeder
{
    public function run(): void
    {
        parent::run();

        app(SiteSettings::class)->save([
            'contact_phone' => SiteSettings::CONTACT_DEFAULTS['contact_phone'],
            'contact_whatsapp' => SiteSettings::CONTACT_DEFAULTS['contact_whatsapp'],
        ]);
    }
}
