<?php

namespace App\Models\Media;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['media_file_id', 'variant', 'disk', 'path', 'mime_type', 'width', 'height', 'size_bytes', 'sha256'])]
#[Hidden(['disk', 'path'])]
class MediaDerivative extends Model
{
    public function mediaFile(): BelongsTo
    {
        return $this->belongsTo(MediaFile::class);
    }
}
