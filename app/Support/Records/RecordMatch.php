<?php

namespace App\Support\Records;

use App\Models\Certificates\Certificate;
use App\Models\Videography\VideographyItem;

/** One public record found by a search. */
final readonly class RecordMatch
{
    public function __construct(
        public string $type, // certificate | video
        public string $code,
        public string $label,
        public string $url,
        public Certificate|VideographyItem $record,
    ) {}

    public static function certificate(Certificate $certificate): self
    {
        return new self('certificate', $certificate->code, 'Certificate / report '.$certificate->code, RecordLookup::certificateUrl($certificate), $certificate);
    }

    public static function video(VideographyItem $item): self
    {
        return new self('video', $item->video_code, 'Product video '.$item->video_code, RecordLookup::videoUrl($item), $item);
    }
}
