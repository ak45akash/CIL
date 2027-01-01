<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Small key/value store for details staff maintain (contact info, social links).
 * Values are cached; blank values are treated as "not approved yet" and hidden.
 */
class SiteSettings
{
    public const FIELDS = [
        'contact_email' => 'Public contact email',
        'contact_phone' => 'Public phone number',
        'contact_whatsapp' => 'WhatsApp number',
        'contact_address' => 'Address',
        'contact_hours' => 'Opening hours',
        'map_url' => 'Map link (Google Maps)',
        'enquiry_notify_email' => 'Send new enquiries to (staff email)',
        'enquiry_notify_cc' => 'CC new enquiry emails to',
        'enquiry_notify_bcc' => 'BCC new enquiry emails to',
        'videography_disclaimer' => 'Default disclaimer shown under product videos',
        'certificate_terms' => 'Default Terms & Conditions shown beside certificates',
        'certificate_details_enabled' => 'Certificate details fields and CSV import enabled',
        'social_instagram' => 'Instagram URL',
        'social_facebook' => 'Facebook URL',
        'social_linkedin' => 'LinkedIn URL',
        'social_youtube' => 'YouTube URL',
        'stat_years' => 'Homepage number: years',
        'stat_reports' => 'Homepage number: reports produced',
        'stat_certificates' => 'Homepage number: certificates produced',
        'stat_customers' => 'Homepage number: happy customers',
        'hero_slide_2_title' => 'Homepage hero slide 2 heading',
        'hero_slide_2_intro' => 'Homepage hero slide 2 text',
        'hero_slide_3_title' => 'Homepage hero slide 3 heading',
        'hero_slide_3_intro' => 'Homepage hero slide 3 text',
    ];

    /**
     * Contact details: address from the archived CIL website (Wayback,
     * 30 Mar 2025 snapshot); phone and WhatsApp are the old website's number,
     * confirmed by Akash on 26 Dec 2026 for both. Used only to fill blank settings;
     * anything staff have entered in the admin always wins.
     */
    public const CONTACT_DEFAULTS = [
        'contact_email' => 'admin@cilindia.in',
        'contact_phone' => '+91 98787 88318',
        'contact_whatsapp' => '+91 98787 88318',
        'contact_address' => 'SCO 54, Second Floor, Sector 23C, Chandigarh, 160022, India',
    ];

    /** Homepage counter labels, in display order. Values come from settings. */
    public const STAT_LABELS = [
        'stat_years' => 'Years and still going',
        'stat_reports' => 'Reports produced',
        'stat_certificates' => 'Certificates produced',
        'stat_customers' => 'Happy customers',
    ];

    private const CACHE_KEY = 'site-settings.v1';

    /** @return array<string, ?string> */
    public function all(): array
    {
        $stored = Cache::rememberForever(self::CACHE_KEY, function () {
            try {
                return Schema::hasTable('site_settings') ? DB::table('site_settings')->pluck('value', 'key')->all() : [];
            } catch (Throwable) {
                return [];
            }
        });

        return collect(self::FIELDS)->mapWithKeys(fn ($label, $key) => [$key => filled($stored[$key] ?? null) ? $stored[$key] : null])->all();
    }

    public function get(string $key): ?string
    {
        return $this->all()[$key] ?? null;
    }

    /** Certificate details/CSV are opt-in; default is simple file-only upload. */
    public function certificateDetailsEnabled(): bool
    {
        return $this->get('certificate_details_enabled') === '1';
    }

    /** @param array<string, ?string> $values */
    public function save(array $values): void
    {
        $now = now();

        foreach (array_intersect_key($values, self::FIELDS) as $key => $value) {
            DB::table('site_settings')->updateOrInsert(
                ['key' => $key],
                ['value' => filled($value) ? trim((string) $value) : null, 'updated_at' => $now, 'created_at' => $now],
            );
        }

        Cache::forget(self::CACHE_KEY);
    }

    /** Fill blank contact settings from CONTACT_DEFAULTS; never overwrite staff entries. */
    public function fillMissingContactDefaults(): void
    {
        $missing = array_filter(
            self::CONTACT_DEFAULTS,
            fn (string $key) => blank($this->get($key)),
            ARRAY_FILTER_USE_KEY,
        );

        if ($missing) {
            $this->save($missing);
        }
    }

    /** tel: href for the public phone number, or null when unset. */
    public function phoneHref(): ?string
    {
        $phone = $this->get('contact_phone');

        return $phone ? 'tel:'.preg_replace('/[^+\d]/', '', $phone) : null;
    }

    /** wa.me URL for the WhatsApp number, or null when unset. */
    public function whatsappUrl(): ?string
    {
        $whatsapp = $this->get('contact_whatsapp');
        $digits = $whatsapp ? preg_replace('/\D/', '', $whatsapp) : '';

        return $digits ? 'https://wa.me/'.$digits : null;
    }

    /**
     * Approved homepage counters only: blank or zero values are hidden, so the
     * site never shows invented numbers. Staff fill these in Site settings
     * once CIL confirms the real figures.
     *
     * @return list<array{value: int, label: string}>
     */
    public function stats(): array
    {
        $stats = [];

        foreach (self::STAT_LABELS as $key => $label) {
            $value = (int) preg_replace('/[^0-9]/', '', (string) $this->get($key));

            if ($value > 0) {
                $stats[] = ['value' => $value, 'label' => $label];
            }
        }

        return $stats;
    }

    /** @return array<string, string> label => url */
    public function socialLinks(): array
    {
        return array_filter([
            'Instagram' => $this->get('social_instagram'),
            'Facebook' => $this->get('social_facebook'),
            'LinkedIn' => $this->get('social_linkedin'),
            'YouTube' => $this->get('social_youtube'),
        ]);
    }
}
