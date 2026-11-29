<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Videography\VideographyItem;
use App\Support\Records\RecordLookup;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin VideographyItem */
class VideographyItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $lookup = app(RecordLookup::class);
        $video = $lookup->videoFile($this->resource);
        $poster = $lookup->poster($this->resource);
        $certificate = $lookup->linkedCertificate($this->resource);

        return [
            'type' => 'video',
            'code' => $this->video_code,
            'video_id' => $this->video_id,
            'title' => $this->displayTitle(),
            'description' => $this->description,
            'details' => $this->publicDetails(),
            'video' => $video ? [
                'url' => route('records.video.file', $this->video_code),
                'mime_type' => $video->mime_type,
                'width' => $video->width,
                'height' => $video->height,
                'duration_seconds' => $video->duration_seconds,
            ] : null,
            'poster_url' => $poster ? route('records.video.poster', $this->video_code) : null,
            'terms' => $this->disclaimer(),
            'certificate' => $certificate ? [
                'code' => $certificate->code,
                'api_url' => route('api.v1.certificates.show', $certificate->code),
                'web_url' => RecordLookup::certificateUrl($certificate),
            ] : null,
            'web_url' => RecordLookup::videoUrl($this->resource),
        ];
    }
}
