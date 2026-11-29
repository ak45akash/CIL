<?php

namespace App\Support\Videography;

use App\Exceptions\VideoCodeException;
use App\Models\Videography\VideographyItem;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Public video codes. Generated: PREFIX + YYYYMMDD + NN (e.g. V2026082201),
 * concurrency-safe like certificate codes. Staff may enter their own code
 * instead (letters, digits, hyphens); codes are unique and never reused.
 */
final class VideoCode
{
    public static function normalise(string $code): string
    {
        return strtoupper(trim($code));
    }

    public static function validateManual(string $code): string
    {
        $code = self::normalise($code);

        if (! preg_match(config('videography.manual_code_pattern'), $code)) {
            throw new VideoCodeException("“{$code}” is not a valid video code. Use 3–32 letters, digits or hyphens.");
        }

        if (self::looksLikeCertificateCode($code)) {
            throw new VideoCodeException("“{$code}” looks like a certificate code (10 digits). Video codes must be distinguishable from certificate codes.");
        }

        return $code;
    }

    public static function looksLikeCertificateCode(string $code): bool
    {
        return (bool) preg_match('/^\d{10}$/', $code);
    }

    public static function isTaken(string $code): bool
    {
        return VideographyItem::withTrashed()->where('video_code', self::normalise($code))->exists();
    }

    /** @return array{date: CarbonImmutable, sequence: int}|null when the code follows the generated format */
    public static function parseGenerated(string $code): ?array
    {
        $prefix = preg_quote(config('videography.code_prefix'), '/');
        $digits = (int) config('videography.code_digits');

        if (! preg_match("/^{$prefix}(\d{4})(\d{2})(\d{2})(\d{{$digits}})$/", self::normalise($code), $m)
            || ! checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return null;
        }

        return ['date' => CarbonImmutable::create((int) $m[1], (int) $m[2], (int) $m[3]), 'sequence' => (int) $m[4]];
    }

    /** @return array{code: string, date: CarbonInterface, sequence: int} */
    public static function next(CarbonInterface $date): array
    {
        $day = $date->format('Y-m-d');
        $digits = (int) config('videography.code_digits');
        $max = (10 ** $digits) - 1;

        return DB::transaction(function () use ($date, $day, $digits, $max) {
            DB::table('videography_daily_sequences')->insertOrIgnore(['date' => $day, 'last_number' => 0, 'created_at' => now(), 'updated_at' => now()]);
            $row = DB::table('videography_daily_sequences')->where('date', $day)->lockForUpdate()->first();

            $number = (int) $row->last_number;
            do {
                $number++;
                if ($number > $max) {
                    throw new VideoCodeException("All {$max} video codes for ".$date->format('d M Y').' are used. Enter a code manually or use another date.');
                }
                $code = config('videography.code_prefix').$date->format('Ymd').str_pad((string) $number, $digits, '0', STR_PAD_LEFT);
            } while (self::isTaken($code));

            DB::table('videography_daily_sequences')->where('date', $day)->update(['last_number' => $number, 'updated_at' => now()]);

            return ['code' => $code, 'date' => $date, 'sequence' => $number];
        });
    }

    /** Keep generation ahead of manually entered codes that use the generated format. */
    public static function registerExisting(string $code): void
    {
        if (! $parsed = self::parseGenerated($code)) {
            return;
        }

        $day = $parsed['date']->format('Y-m-d');
        DB::table('videography_daily_sequences')->insertOrIgnore(['date' => $day, 'last_number' => 0, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('videography_daily_sequences')->where('date', $day)->where('last_number', '<', $parsed['sequence'])
            ->update(['last_number' => $parsed['sequence'], 'updated_at' => now()]);
    }
}
