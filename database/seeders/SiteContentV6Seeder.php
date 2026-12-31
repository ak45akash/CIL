<?php

namespace Database\Seeders;

use App\Models\Videography\VideographyField;
use App\Support\SiteSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * V6: the real Terms & Conditions from the old cilindia.in site, and
 * the old site's phone/WhatsApp number (9878788318 for both, via the
 * V5 force-update now pointing at the restored default).
 *
 * Source: the old site's search-result template
 * (wp-content/themes/astra-child/search.php, last modified 2023-04-14),
 * which showed one set of terms beside certificate/report results and a
 * different set beside video results. Akash asked for the terms exactly
 * as they were on the old site, so the text is verbatim, original
 * spelling included. No legal point is added, removed or reworded.
 *
 * Forces both settings so staging shows the old terms, and clears the
 * per-record demo terms on the three staging demo records so their pages
 * fall back to these defaults. Real records are never touched.
 * Safe to re-run.
 *
 *   php artisan db:seed --class=SiteContentV6Seeder --force
 */
class SiteContentV6Seeder extends SiteContentV5Seeder
{
    public const CERTIFICATE_TERMS = <<<'TERMS'
The Identification Certificate and report is issued by CIL and accepted by the client on the following terms and conditions:-

1. CIL has carried out identification and grading of the article(s) referred to in this certificate/report, utilizing advanced and up-to-date gemological instruments and equipments vailable at the time of examination. Evidence of known treatments, simulants and synthetics are detected and dislose. However, technology used in treatments, processing and synthetics are continuously evolving, hence it might not always be possible to determine the article(s).

2. By making this report, CIL does not agree to purchase or replace the article(s). Neither the client nor any purchaser of the article(s) shall regard this report as an appraisal or as a guaranty/warranty. CIL operates as an independent laboratory andhas no financial interest in the sale/purchase of any gemstone/jewellery.

3. Opinions may vary as to the characteristics covered in this report/certificate, hence neither CIL nor any member of its staff shall, at any time, be held responsible for any discrepancy which may result from the application of other grading and identification.

4. In the event of any claim by the Client or any person for the damage to the article(s), directly or indirectly from this report, the liability of CIL shall be limited to the amount it receives as a fee in connection with this report.

5. Subject to Chandigarh Jurisdiction.

6. Details mentioned in CIL certificate and report are given or mentioned by the submitting client(Supplier, Manufacturer, Jeweller or consumer). Therefore, CIL will not be responsible for Purity of Gold, Hallmarking of Gold, Gross weight of article, Diamond weight in the article and stone weight in the article.
TERMS;

    public const VIDEO_TERMS = <<<'TERMS'
The Identification Certificate and report is issued by CIL and accepted by the client on the following terms and conditions:-

1. CIL has made the video of the article(s) and is only providing visuals of the article. If any article is Certified from CIL, then we have mentioned Certification Number for the same and CIL has carried out identification and grading of the article(s) referred to in this certificate/report, utilizing advanced and up-to-date gemological instruments and equipment available at the time of examination. Evidence of known treatments, simulants and synthetics are detected and disclosed. However, technology used in treatments, processing and synthetics are continuously evolving, hence it might not always be possible to determine the article(s).

2. If any article is not Certified from CIL, then Product details mentioned on our Video Section are given by the Submitting client(Supplier, Manufacturer, Jeweler or consumer). If in any case the details went wrong. CIL will not be responsible for Metal Type, Purity of Gold, Hallmarking of Gold, Gross weight of the article, Diamond weight in the article and stone weight in the article.

3. By making this video, CIL does not agree to purchase, sell or replace the article(s). Neither the client nor any purchaser of the article(s) shall regard this video as an appraisal or as a guarantee/warranty. CIL operates as an independent laboratory and has no financial interest in the sale/purchase of any gemstone/jewelry.

4. In the event of any claim by the Client or any person for the damage to the article(s), directly or indirectly while making this Video, the liability of CIL shall be limited to the amount it receives as a fee in connection with Videography.

5. Subject to Chandigarh Jurisdiction.
TERMS;

    /** Staging demo records whose per-record demo terms should not hide the defaults. */
    private const DEMO_CERTIFICATE_CODES = ['2026122501', '2026122502'];

    private const DEMO_VIDEO_CODES = ['V2026122501'];

    public function run(): void
    {
        parent::run();

        app(SiteSettings::class)->save([
            'certificate_terms' => self::CERTIFICATE_TERMS,
            'videography_disclaimer' => self::VIDEO_TERMS,
        ]);

        if (Schema::hasTable('certificates')) {
            DB::table('certificates')
                ->whereIn('code', self::DEMO_CERTIFICATE_CODES)
                ->update(['terms' => null]);
        }

        // Product Details fields exactly as the old video result showed
        // them: canonical fifteen, in order, nothing extra active.
        if (Schema::hasTable('videography_fields')) {
            foreach (VideographyFieldsSeeder::FIELDS as $i => [$key, $label, $type, $unit]) {
                VideographyField::updateOrCreate(
                    ['key' => $key],
                    ['label' => $label, 'type' => $type, 'unit' => $unit, 'is_public' => true, 'is_active' => true, 'sort' => ($i + 1) * 10],
                );
            }

            VideographyField::whereNotIn('key', array_column(VideographyFieldsSeeder::FIELDS, 0))
                ->update(['is_active' => false]);
        }

        if (Schema::hasTable('videography_items')) {
            DB::table('videography_items')
                ->whereIn('video_code', self::DEMO_VIDEO_CODES)
                ->update(['terms' => null]);
        }
    }
}
