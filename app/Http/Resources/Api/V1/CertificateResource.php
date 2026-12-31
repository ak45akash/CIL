<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Certificates\Certificate;
use App\Support\Records\RecordLookup;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Certificate */
class CertificateResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $lookup = app(RecordLookup::class);
        $report = $lookup->report($this->resource);
        $image = $lookup->itemImage($this->resource);

        return [
            'type' => 'certificate',
            'code' => $this->code,
            'issue_date' => $this->issue_date?->toDateString(),
            'details' => $this->publicDetails(),
            'report' => $report ? [
                'url' => route('records.certificate.report', $this->code),
                'mime_type' => $report->mime_type,
                'size_bytes' => $report->size_bytes,
            ] : null,
            'image' => $image ? ImagePayload::via($image, fn (string $v) => route('records.certificate.image', [$this->code, $v]), 'Item covered by certificate '.$this->code) : null,
            'terms' => $this->termsText(),
            'web_url' => RecordLookup::certificateUrl($this->resource),
        ];
    }
}
