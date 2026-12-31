<?php

namespace Database\Seeders;

use App\Support\SiteSettings;

/**
 * V4 refresh: current StarterContent (long homepage, 4Cs, CVD-lab About,
 * expanded Videography, SEO copy), archived contact details with
 * admin@cilindia.in and three SEO blog drafts. (Phone/WhatsApp were
 * later confirmed by Akash; SiteContentV5Seeder applies them.) Safe to re-run; staff edits to contact
 * details and blog drafts are preserved (only the earlier V3.1 defaults
 * info@cilindia.in / the archived phone as WhatsApp are corrected).
 *
 *   php artisan db:seed --class=SiteContentV4Seeder --force
 */
class SiteContentV4Seeder extends SiteContentV31Seeder
{
    public function run(): void
    {
        parent::run();

        $settings = app(SiteSettings::class);
        $corrections = [];

        if ($settings->get('contact_email') === 'info@cilindia.in') {
            $corrections['contact_email'] = 'admin@cilindia.in';
        }

        // An old archived/dummy WhatsApp value is corrected to the default.
        if (in_array(preg_replace('/\D/', '', (string) $settings->get('contact_whatsapp')), ['919878788318', '910000000000'], true)) {
            $corrections['contact_whatsapp'] = SiteSettings::CONTACT_DEFAULTS['contact_whatsapp'];
        }

        if ($corrections) {
            $settings->save($corrections);
        }

        $this->call(BlogDraftsSeeder::class);
    }
}
