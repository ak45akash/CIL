<?php

namespace App\Models\Media;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['disk', 'path', 'original_filename', 'mime_type', 'size_bytes', 'sha256', 'replaced_by', 'replaced_at'])]
#[Hidden(['disk', 'path'])]
class MediaFileVersion extends Model
{
    protected function casts(): array
    {
        return ['replaced_at' => 'datetime'];
    }

    public function mediaFile(): BelongsTo
    {
        return $this->belongsTo(MediaFile::class);
    }

    public function replacedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'replaced_by')->withTrashed();
    }
}
