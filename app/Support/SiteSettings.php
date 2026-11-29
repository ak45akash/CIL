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
        'videography_disclaimer' => 'Default disclaimer shown under product videos',
        'social_instagram' => 'Instagram URL',
        'social_facebook' => 'Facebook URL',
        'social_linkedin' => 'LinkedIn URL',
        'social_youtube' => 'YouTube URL',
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
