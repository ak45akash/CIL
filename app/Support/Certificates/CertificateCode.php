<?php

namespace App\Support\Certificates;

use App\Exceptions\CertificateCodeException;
use App\Models\Certificates\Certificate;
use App\Models\Certificates\CertificateAlias;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Certificate codes: YYYYMMDDNN (e.g. 2026082219 = 19th certificate of 22 Aug 2026).
 *
 * Generation is concurrency-safe: the day's sequence row is locked inside a
 * transaction, codes already used (e.g. imported legacy codes) are skipped,
 * and the unique index on certificates.code is the final guard.
 */
final class CertificateCode
{
    /** @return array{date: CarbonImmutable, sequence: int} */
    public static function parse(string $code): array
    {
        $code = trim($code);

        if (! preg_match(config('certificates.code_pattern'), $code, $m)) {
            throw new CertificateCodeException("“{$code}” is not a valid certificate code. Codes are 10 digits: YYYYMMDD followed by a 2-digit number.");
        }

        [, $year, $month, $day, $sequence] = $m;

        if (! checkdate((int) $month, (int) $day, (int) $year)) {
            throw new CertificateCodeException("“{$code}” does not start with a real date ({$year}-{$month}-{$day}).");
        }

        if ((int) $sequence === 0) {
            throw new CertificateCodeException("“{$code}” ends in 00; daily numbers start at 01.");
        }

        return ['date' => CarbonImmutable::create((int) $year, (int) $month, (int) $day), 'sequence' => (int) $sequence];
    }

    public static function isValid(string $code): bool
    {
        try {
            self::parse($code);

            return true;
        } catch (CertificateCodeException) {
            return false;
        }
    }

    public static function make(CarbonInterface $date, int $sequence): string
    {
        return $date->format('Ymd').str_pad((string) $sequence, 2, '0', STR_PAD_LEFT);
    }

    /** True if the code is used by a certificate (including deleted ones) or as an alias. */
    public static function isTaken(string $code): bool
    {
        return Certificate::withTrashed()->where('code', $code)->exists()
            || CertificateAlias::where('alias', $code)->exists();
    }

    /**
     * Reserve the next free code for a date. Call inside the transaction that
     * creates the certificate so a failed save does not burn the number.
     */
    public static function next(CarbonInterface $date): array
    {
        $day = $date->format('Y-m-d');

        return DB::transaction(function () use ($date, $day) {
            DB::table('certificate_daily_sequences')->insertOrIgnore(['date' => $day, 'last_number' => 0, 'created_at' => now(), 'updated_at' => now()]);
            $row = DB::table('certificate_daily_sequences')->where('date', $day)->lockForUpdate()->first();

            $number = (int) $row->last_number;
            do {
                $number++;
                if ($number > 99) {
                    throw new CertificateCodeException('All 99 certificate numbers for '.$date->format('d M Y').' are used. CIL needs to decide how to handle more than 99 certificates in a day.');
                }
                $code = self::make($date, $number);
            } while (self::isTaken($code));

            DB::table('certificate_daily_sequences')->where('date', $day)->update(['last_number' => $number, 'updated_at' => now()]);

            return ['code' => $code, 'sequence' => $number];
        });
    }

    /** After storing an existing (legacy) code, make sure generation continues after it. */
    public static function registerExisting(string $code): void
    {
        ['date' => $date, 'sequence' => $sequence] = self::parse($code);
        $day = $date->format('Y-m-d');

        DB::table('certificate_daily_sequences')->insertOrIgnore(['date' => $day, 'last_number' => 0, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('certificate_daily_sequences')->where('date', $day)->where('last_number', '<', $sequence)
            ->update(['last_number' => $sequence, 'updated_at' => now()]);
    }
}
