<?php

namespace App\Support\Records;

use App\Models\Certificates\Certificate;
use App\Models\Media\MediaFile;
use App\Models\Videography\VideographyItem;
use App\Support\Videography\VideoCode;

/**
 * Finds published certificates and videos by their public code. Used by the website
 * (search box, result pages, legacy QR redirects) and later by the API. Certificates and
 * videos stay separate: a code is looked up in both, and if both match the visitor chooses.
 */
final class RecordLookup
{
    public const MAX_LENGTH = 191;

    /** Search and result pages are public in production only once CIL_SEARCH_ENABLED is set. */
    public static function isLive(): bool
    {
        return (bool) config('cil.search_enabled') || ! app()->isProduction();
    }

    /**
     * Tidy what a visitor typed: trim, drop spaces, upper-case, and remove separators
     * from all-digit codes ("2026 0822 19" or "2026-08-22-19" → "2026082219").
     */
    public static function normalise(?string $input): string
    {
        $code = strtoupper(preg_replace('/\s+/u', '', (string) $input));

        if (preg_match('/^[\d\-.\/]+$/', $code)) {
            $code = preg_replace('/\D/', '', $code);
        }

        return mb_substr($code, 0, self::MAX_LENGTH + 1);
    }

    public static function isPlausible(string $code): bool
    {
        return trim($code) !== '' && mb_strlen(trim($code)) <= self::MAX_LENGTH
            && ! preg_match('/[\/\\\\\x00-\x1F\x7F]/u', $code);
    }

    /**
     * Ways the same ID may be typed, best first: exactly as given (names are
     * kept exactly, spaces and case included), then the old tidy forms so
     * printed codes typed with spaces/hyphens or in lower case still match.
     *
     * @return list<string>
     */
    public static function candidates(?string $input): array
    {
        $raw = trim((string) $input);

        return array_values(array_unique(array_filter([
            $raw,
            self::normalise($raw),
            strtoupper($raw),
            preg_replace('/\s+/u', '', $raw),
        ], fn (string $c) => self::isPlausible($c))));
    }

    /** @return list<RecordMatch> */
    public function find(?string $input): array
    {
        return array_values(array_filter([
            ($c = $this->certificate((string) $input)) ? RecordMatch::certificate($c) : null,
            ($v = $this->video((string) $input)) ? RecordMatch::video($v) : null,
        ]));
    }

    /** A published certificate by its current code or an old alias. */
    public function certificate(string $code): ?Certificate
    {
        foreach (self::candidates($code) as $candidate) {
            $certificate = Certificate::findByCodeOrAlias($candidate);
            if ($certificate) {
                return $certificate->isPubliclyVisible() ? $certificate : null;
            }
        }

        return null;
    }

    public function video(string $code): ?VideographyItem
    {
        foreach (self::candidates($code) as $candidate) {
            $item = VideographyItem::whereRaw('LOWER(video_code) = ?', [mb_strtolower($candidate)])->first();
            if ($item) {
                return $item->isPubliclyVisible() ? $item : null;
            }
        }

        return null;
    }

    /* Files visitors may open (all served through the record routes, never /media). */

    /** The report file, when the certificate allows it and it is a PDF or image. */
    public function report(Certificate $certificate): ?MediaFile
    {
        if (! $certificate->report_public) {
            return null;
        }

        $report = $certificate->reportMedia;

        return $report && ! $report->trashed() && ($report->isPdf() || $report->isImage()) ? $report : null;
    }

    public function itemImage(Certificate $certificate): ?MediaFile
    {
        return self::usable($certificate->imageMedia, 'image');
    }

    public function videoFile(VideographyItem $item): ?MediaFile
    {
        return self::usable($item->videoMedia, 'video');
    }

    /**
     * The chosen poster image (largest web copy up to 1600px), else the frame captured from the video.
     *
     * @return array{0: MediaFile, 1: string}|null  [file, variant]
     */
    public function poster(VideographyItem $item): ?array
    {
        if ($poster = self::usable($item->posterMedia, 'image')) {
            return [$poster, $poster->bestDerivative(1600)?->variant ?? 'original'];
        }

        $video = $this->videoFile($item);

        return $video?->derivative('poster') ? [$video, 'poster'] : null;
    }

    /** The published certificate matching the video's Certification ID (informational link only). */
    public function linkedCertificate(VideographyItem $item): ?Certificate
    {
        $certificate = $item->matchingCertificate();

        return $certificate?->isPubliclyVisible() ? $certificate : null;
    }

    /** @param 'image'|'video' $kind */
    private static function usable(?MediaFile $media, string $kind): ?MediaFile
    {
        if (! $media || $media->trashed()) {
            return null;
        }

        return ($kind === 'image' ? $media->isImage() : $media->isVideo()) ? $media : null;
    }

    public static function searchUrl(?string $code = null): string
    {
        return $code === null ? route('records.search') : url('/').'?s='.urlencode($code);
    }

    /** The one canonical public address, exactly as printed on QR codes: /?s=CODE. */
    public static function certificateUrl(Certificate $certificate): string
    {
        return self::searchUrl($certificate->code);
    }

    public static function videoUrl(VideographyItem $item): string
    {
        return self::searchUrl($item->video_code);
    }
}
