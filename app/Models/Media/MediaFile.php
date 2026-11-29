<?php

namespace App\Models\Media;

use App\Contracts\UsesMedia;
use App\Enums\MediaKind;
use App\Enums\MediaProcessingStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * A file in the media library. The original is stored byte-for-byte on a
 * private disk and identified publicly only by its UUID.
 *
 * @property MediaKind $kind
 * @property MediaProcessingStatus $processing_status
 */
#[Fillable(['folder_id', 'is_public', 'title', 'alt_text', 'caption', 'description'])]
#[Hidden(['disk', 'path'])]
class MediaFile extends Model
{
    use LogsActivity, SoftDeletes;

    protected function casts(): array
    {
        return [
            'kind' => MediaKind::class,
            'processing_status' => MediaProcessingStatus::class,
            'is_public' => 'boolean',
            'size_bytes' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
            'duration_seconds' => 'float',
            'processed_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function folder(): BelongsTo
    {
        return $this->belongsTo(MediaFolder::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by')->withTrashed();
    }

    public function derivatives(): HasMany
    {
        return $this->hasMany(MediaDerivative::class);
    }

    public function versions(): HasMany
    {
        return $this->hasMany(MediaFileVersion::class)->latest('replaced_at');
    }

    public function usages(): HasMany
    {
        return $this->hasMany(MediaUsage::class);
    }

    public function scopeOfKind(Builder $query, MediaKind $kind): void
    {
        $query->where('kind', $kind);
    }

    public function isImage(): bool
    {
        return $this->kind === MediaKind::Image;
    }

    public function isVideo(): bool
    {
        return $this->kind === MediaKind::Video;
    }

    public function isPdf(): bool
    {
        return $this->kind === MediaKind::Pdf;
    }

    public function derivative(string $variant): ?MediaDerivative
    {
        return $this->derivatives->firstWhere('variant', $variant);
    }

    /** Responsive image derivatives ordered by width. */
    public function responsiveDerivatives(): Collection
    {
        return $this->derivatives
            ->filter(fn (MediaDerivative $d) => str_starts_with($d->variant, 'w'))
            ->sortBy('width')
            ->values();
    }

    /** Smallest derivative at least $width wide, else the largest available. */
    public function bestDerivative(int $width): ?MediaDerivative
    {
        $all = $this->responsiveDerivatives();

        return $all->first(fn (MediaDerivative $d) => $d->width >= $width) ?? $all->last();
    }

    /**
     * Public URL (only meaningful when is_public). Includes a version segment
     * derived from the checksum so browsers can cache aggressively.
     */
    public function publicUrl(string $variant = 'original'): string
    {
        return route('media.show', [
            'media' => $this->uuid,
            'variant' => $variant,
            'name' => $this->downloadName($variant),
            'v' => substr($variant === 'original' ? $this->sha256 : ($this->derivative($variant)?->sha256 ?? $this->sha256), 0, 12),
        ]);
    }

    /** Short-lived signed URL staff can use to preview private files. */
    public function previewUrl(string $variant = 'original', int $minutes = 30): string
    {
        return URL::temporarySignedRoute('media.preview', now()->addMinutes($minutes), [
            'media' => $this->uuid,
            'variant' => $variant,
        ]);
    }

    /** Thumbnail for admin lists: a small derivative/poster if available. */
    public function thumbnailUrl(): ?string
    {
        $variant = match (true) {
            $this->isImage() && $this->bestDerivative(320) !== null => $this->bestDerivative(320)->variant,
            $this->isVideo() && $this->derivative('poster') !== null => 'poster',
            $this->isImage() => 'original',
            default => null,
        };

        return $variant ? $this->previewUrl($variant, 120) : null;
    }

    public function downloadName(string $variant = 'original'): string
    {
        $base = Str::slug(pathinfo($this->original_filename, PATHINFO_FILENAME)) ?: 'file';

        if ($variant === 'original') {
            return "{$base}.{$this->extension}";
        }

        $derivative = $this->derivative($variant);
        $extension = $derivative ? (explode('/', $derivative->mime_type)[1] ?? 'bin') : 'bin';

        return "{$base}-{$variant}.{$extension}";
    }

    public function humanSize(): string
    {
        return \Illuminate\Support\Number::fileSize($this->size_bytes, precision: 1);
    }

    /**
     * Where this file is used.
     *
     * @return Collection<int, array{label: string, url: ?string, field: string, published: bool}>
     */
    public function usageReport(): Collection
    {
        return $this->usages()->with('usable')->get()
            ->filter(fn (MediaUsage $usage) => $usage->usable instanceof UsesMedia)
            ->map(fn (MediaUsage $usage) => [
                'label' => $usage->usable->mediaUsageLabel(),
                'url' => $usage->usable->mediaUsageUrl(),
                'field' => $usage->field,
                'published' => $usage->usable->isPubliclyVisible(),
            ])
            ->values();
    }

    public function isInUse(): bool
    {
        return $this->usages()->exists();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('media')
            ->logOnly(['title', 'alt_text', 'caption', 'description', 'is_public', 'folder_id', 'original_filename', 'sha256'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
